<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class PollExport implements FromCollection, WithHeadings
{
    protected $polls;

    public function __construct($polls)
    {
        $this->polls = $polls;
    }

    public function collection()
    {
        return $this->polls->map(function ($poll) {
            // Status calculation
            if (now()->lt($poll->start_date)) {
                $status = 'Upcoming';
            } elseif (now()->gt($poll->end_date)) {
                $status = 'Ended';
            } else {
                $status = 'Running';
            }

            return [
                'User'         => trim(($poll->user->first_name ?? 'Unknown') . ' ' . ($poll->user->last_name ?? '')),
                'Question'     => $poll->question,
                'Neighborhood' => $poll->neighborhood->name ?? 'Not Found',
                'Start Date'   => $poll->start_date->format('d M, Y'),
                'End Date'     => $poll->end_date->format('d M, Y'),
                'Status'       => $status,
                'Votes'        => $poll->votes()->count(), // Always returns int (0 bhi aayega)
                'Created On'   => $poll->created_at->format('d-m-Y'),
            ];
        });
    }

    public function headings(): array
    {
        return [
            'User',
            'Question',
            'Neighborhood',
            'Start Date',
            'End Date',
            'Status',
            'Votes',
            'Created On',
        ];
    }
}
