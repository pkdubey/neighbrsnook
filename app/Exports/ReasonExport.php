<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ReasonExport implements FromCollection, WithHeadings, WithMapping
{
    protected $reasons;

    public function __construct($reasons)
    {
        $this->reasons = $reasons;
    }

    public function collection()
    {
        return $this->reasons;
    }

    public function headings(): array
    {
        return [
            '#ID',
            'Reason Name',
            'Admin ID',
            'Status',
            'Created At',
        ];
    }

    public function map($reason): array
    {
        return [
            $reason->id,
            $reason->reason_name,
            $reason->admin_id,
            $reason->status ? 'Active' : 'Inactive',
            $reason->created_at->format('d-m-y'),
        ];
    }
}
