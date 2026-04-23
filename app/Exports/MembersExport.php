<?php

namespace App\Exports;

use App\Models\User;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Carbon\Carbon;

class MembersExport implements FromCollection, WithHeadings, WithMapping
{
    protected $type;

    public function __construct($type)
    {
        $this->type = $type;
    }

    public function collection()
    {
        $query = User::with([
            'Neighborhood',
            'City',
            'awaiting',
            'awaiting.awaitBy',
            'currentLocation',
            'neighborhoodRequests',
            'neighborhoodRequests.city',
            'latestDevice',
            'latestConversation',
            'latestConversation.admin'
        ])->where('verified', 0);
        
        // Apply type filter if needed
        if ($this->type && $this->type !== 'all') {
            // Add your type filtering logic here if necessary
            // Example: $query->where('type', $this->type);
        }
        
        return $query->get();
    }

    public function headings(): array
    {
        return [
            '#',
            'UserName',
            'Status',
            'Neighborhood',
            'City',
            'Device Platform',
            'Location Service',
            '1st Step',
            '2nd Step',
            'Latest Step Date',
            'Phone',
			'Doc Status',
            'Last Conversation',
            'Last Conversation Date',
            'Last Conversation Type',
            'Last Conversation By',
            'Created On',
            'Awaited On',
            'Awaited By',
            'From Location',
            'For Location',
            'Email',
            'Area_Search',
            'Area_City',
            'Device ID',
            'Device Model',            
            'Last Device Login',
            'Last Activity',
            'Updated At',
        ];
    }

    public function map($user): array
    {
        static $index = 0;
        $index++;

        // Status logic - FIXED: Added proper order and conditions
        if ($user->verified == 1) {
            $status = 'Active';
        } elseif ($user->first_step == 1 && $user->second_step == 1 ) {
            $status = 'Pending';
        } elseif ($user->first_step == 0 || $user->second_step == 0) {
            $status = 'Incomplete';
        } else {
            $status = '-';
        }

        // Calculate latest step date - FIXED: Better null/empty handling
        $stepDates = collect();
        if ($user->first_step_at) {
            $stepDates->push($this->parseDate($user->first_step_at));
        }
        if ($user->second_step_at) {
            $stepDates->push($this->parseDate($user->second_step_at));
        }
       
        $latestStepDate = $stepDates->isNotEmpty() ? $stepDates->max()->format('Y-m-d H:i:s') : '-';

        // Format last conversation data
        $lastConversation = 'No conversations yet';
        $lastConversationDate = '-';
        $lastConversationType = '-';
        $lastConversationBy = '-';
        
        if ($user->latestConversation) {
            $conv = $user->latestConversation;
            
            // Truncate message to reasonable length for Excel
            $message = $conv->message ?? '';
            $lastConversation = strlen($message) > 50 ? substr($message, 0, 47) . '...' : ($message ?: '-');
            
            // Format date
            $lastConversationDate = $conv->created_at ? $conv->created_at->format('Y-m-d H:i:s') : '-';
            
            // Get conversation type (capitalize first letter)
            $lastConversationType = $conv->type ? ucfirst($conv->type) : '-';
            
            // Get admin name with null safety
            $lastConversationBy = $conv->admin && $conv->admin->username ? $conv->admin->username : 'Unknown';
        }

        // Get last device login date (using created_at as login timestamp)
        $lastDeviceLogin = $user->latestDevice && $user->latestDevice->created_at 
            ? $user->latestDevice->created_at->format('Y-m-d H:i:s') 
            : 'N/A';

        // Calculate last activity - FIXED: Proper null checking
        $lastActivity = 'N/A';
        if ($user->user_updated_at) {
            $lastActivity = $user->updated_at ? $user->updated_at->format('Y-m-d H:i:s') : 'N/A';
        } else {
            $lastActivity = $user->created_at ? $user->created_at->format('Y-m-d H:i:s') : 'N/A';
        }

        // FIXED: Get user name with proper fallback
        $userName = $user->name ?: ($user->first_name && $user->last_name ? $user->first_name . ' ' . $user->last_name : 'N/A');

        // FIXED: location service logic
        $platformService = 'OFF';
        if (isset($user->currentLocation) && $user->currentLocation && 
            !empty($user->currentLocation->latitude) && 
            !empty($user->currentLocation->longitude)) {
            $platformService = 'ON';
        }

        return [
            $index,
            $userName,
            $status,
            $user->Neighborhood && $user->Neighborhood->name ? $user->Neighborhood->name : 'No Neighbourhood Found',
            $user->City && $user->City->name ? $user->City->name : 'No City Found',
            $user->latestDevice && $user->latestDevice->device_platform ? $user->latestDevice->device_platform : 'N/A',
            $platformService,
            $user->first_step == 1 ? 'Completed' : 'Waiting',
            $user->second_step == 1 ? 'Completed' : 'Waiting',
            $latestStepDate,
            $user->phone_no ?? '-',
			$user->doc_status == 1 ? 'Doc Uploaded' : 'Do it later',
            $lastConversation,
            $lastConversationDate,
            $lastConversationType,
            $lastConversationBy,
            $user->created_at ? $user->created_at->format('Y-m-d H:i:s') : '-',
            $user->awaiting && $user->awaiting->created_at ? $user->awaiting->created_at->format('Y-m-d H:i:s') : '-',
            $user->awaiting && $user->awaiting->awaitBy && $user->awaiting->awaitBy->username ? $user->awaiting->awaitBy->username : '-',
            $user->currentLocation && $user->currentLocation->address ? $user->currentLocation->address : '-',
            $user->neighborhoodRequests && $user->neighborhoodRequests->address ? $user->neighborhoodRequests->address : '-',
            $user->email ?? '-',
            $user->neighborhoodRequests && $user->neighborhoodRequests->area ? $user->neighborhoodRequests->area : '-',
            $user->neighborhoodRequests && $user->neighborhoodRequests->city && $user->neighborhoodRequests->city->name ? $user->neighborhoodRequests->city->name : '-',
            $user->latestDevice && $user->latestDevice->device_id ? $user->latestDevice->device_id : 'N/A',
            $user->latestDevice && $user->latestDevice->device_model ? $user->latestDevice->device_model : 'N/A',            
            $lastDeviceLogin,
            $lastActivity,
            $user->updated_at ? $user->updated_at->format('Y-m-d H:i:s') : 'N/A',
        ];
    }

    /**
     * Parse date string to Carbon instance
     */
    private function parseDate($date)
    {
        if ($date instanceof Carbon) {
            return $date;
        }
        return $date ? Carbon::parse($date) : null;
    }
}