<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class InterestExport implements FromCollection, WithHeadings, WithMapping
{
    protected $interests;

    public function __construct($interests)
    {
        $this->interests = $interests;
    }

    public function collection()
    {
        return $this->interests;
    }

    public function headings(): array
    {
        return [
            '#ID',
            'Name',
            'Admin ID',
            'Status',
            'Created At',
        ];
    }

    public function map($interest): array
    {
        return [
            $interest->id,
            $interest->interest_name,
            $interest->admin_id,
            $interest->status ? 'Active' : 'Inactive',
            $interest->created_at->format('d-m-y'),
        ];
    }
}
