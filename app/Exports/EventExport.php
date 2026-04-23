<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class EventExport implements FromCollection, WithHeadings, WithMapping
{
    protected $events;

    public function __construct($events)
    {
        $this->events = $events;
    }

    public function collection()
    {
        return $this->events;
    }

    public function headings(): array
    {
        return [
            '#ID',
            'Title',
            'Event ID',
            'Neighborhood',
            'Created By',
            'Event Date',
            'Status',
            'Created At',
        ];
    }

    public function map($event): array
    {
        return [
            $event->id,
            $event->title,
            $event->id, // Event ID same rakha hai, agar alag field ho to yahan change karo
            optional($event->neighborhood)->name ?? '-',
            ($event->user->first_name ?? 'N/A') . ' ' . ($event->user->last_name ?? ''),
            \Carbon\Carbon::parse($event->event_date)->format('d M Y'),
            $event->status ? 'Active' : 'Inactive',
            $event->created_at->format('d M Y h:i A'),
        ];
    }
}
