<?php

namespace App\Exports;

use App\Models\User;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class MembersApprovedExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection()
    {
        return User::with([
            'Neighborhood',
            'City',
            'latestDevice',
            'approval',
            'approval.verifiedBy'
        ])->where('verified', 1)->get();
    }

    public function headings(): array
    {
        return [
            '#',
            'Member',
            'Status',
            'Neighborhood',
            'City',
			'Device Platform',
			'Location Service',
            'Phone',
            'Created On',
            'Verified On',
            'Verified By',
            'Email',
            'Device ID',
            'Device Model',            
            'Last Device Login', // New column added
            'Last Activity', // New column added
            'Updated At', // New column added
        ];
    }

    public function map($user): array
    {
        static $index = 0;
        $index++;

        // Status logic
        if ($user->first_step == 1 && $user->second_step == 1 && $user->third_step == 1 && $user->verified == 0) {
            $status = 'Pending';
        } elseif ($user->first_step == 0 || $user->second_step == 0 || $user->third_step == 0) {
            $status = 'Incomplete';
        } elseif ($user->verified == 1) {
            $status = 'Active';
        } else {
            $status = '-';
        }

        // Get last device login date (using created_at as login timestamp)
        $lastDeviceLogin = $user->latestDevice?->created_at?->format('Y-m-d H:i:s') ?? 'N/A';

        // Calculate last activity (same as in the view: user_updated_at ? updated_at : created_at)
        $lastActivity = optional($user->user_updated_at ? $user->updated_at : $user->created_at)?->format('Y-m-d H:i:s') ?? 'N/A';
		 // FIXED: location service logic
        $platformService = 'OFF';
        if (isset($user->currentLocation) && $user->currentLocation && 
            !empty($user->currentLocation->latitude) && 
            !empty($user->currentLocation->longitude)) {
            $platformService = 'ON';
        }

        return [
            $index,
            $user->name ?: $user->first_name . ' ' . $user->last_name,
            $status,
            $user->Neighborhood->name ?? 'No Neighbourhood Found',
            $user->City->name ?? 'No City Found',
			$user->latestDevice?->device_platform ?? 'N/A',
			$platformService,
            $user->phone_no,
            $user->created_at ? $user->created_at->format('Y-m-d H:i:s') : '-',
            optional($user->approval)->created_at ? optional($user->approval)->created_at->format('Y-m-d H:i:s') : '-',
            $user->approval?->verifiedBy?->username ?? '-',
            $user->email,
            $user->latestDevice?->device_id ?? 'N/A',
            $user->latestDevice?->device_model ?? 'N/A',            
            $lastDeviceLogin, // Last Device Login value
            $lastActivity, // Last Activity value
            $user->updated_at ? $user->updated_at->format('Y-m-d H:i:s') : 'N/A', // Updated At
        ];
    }
}