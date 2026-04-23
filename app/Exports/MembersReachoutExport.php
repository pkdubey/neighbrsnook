<?php

namespace App\Exports;

use App\Models\User;
use App\Models\Neighborhood;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class MembersReachoutExport implements FromCollection, WithHeadings
{
    protected $from;
    protected $to;

    public function __construct($from, $to)
    {
        $this->from = Carbon::parse($from)->startOfDay();
        $this->to   = Carbon::parse($to)->endOfDay();
    }

    public function collection()
    {
        $users = User::whereHas('activeReachoutRequest')
            ->with(['activeReachoutRequest.city', 'activeReachoutRequest.state'])
            ->whereBetween('created_at', [$this->from, $this->to])
            ->orderBy('id', 'desc')
            ->get();

        $data = [];

        foreach ($users as $user) {

            $neigh_avail = null;
            $avail_neighbourhood = "N/A";

            if ($user->activeReachoutRequest && $user->activeReachoutRequest->area) {
                $neigh_avail = Neighborhood::where('name', $user->activeReachoutRequest->area)->first();
                if ($neigh_avail) {
                    $avail_neighbourhood = $neigh_avail->name;
                }
            }

            $data[] = [
                'Username' => $user->name ?: $user->first_name . ' ' . $user->last_name,
                'Email' => $user->email,
                'Phone' => $user->phone_no,
                'Address' =>
                    ($user->activeReachoutRequest->area ?? '') . ' ' .
                    ($user->activeReachoutRequest->city->name ?? '') . ' ' .
                    ($user->activeReachoutRequest->state->name ?? '') . ', ' .
                    ($user->activeReachoutRequest->pincode ?? ''),
                'City' => $user->activeReachoutRequest->city->name ?? 'N/A',
                'State' => $user->activeReachoutRequest->state->name ?? 'N/A',
                'Requested Neighborhood' => $user->activeReachoutRequest->area ?? 'No Request',
                'Available Neighborhood' => $avail_neighbourhood,
                'Status' => 'Pending',
                'Joined Date' => $user->created_at->format('d-m-Y'),
            ];
        }

        return collect($data);
    }

    public function headings(): array
    {
        return [
            'Username',
            'Email',
            'Phone',
            'Address',
            'City',
            'State',
            'Requested Neighborhood',
            'Available Neighborhood',
            'Status',
            'Joined Date',
        ];
    }
}