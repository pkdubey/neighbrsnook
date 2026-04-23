<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ProfessionExport implements FromCollection, WithHeadings, WithMapping
{
    protected $professions;

    public function __construct($professions)
    {
        $this->professions = $professions;
    }

    public function collection()
    {
        return $this->professions;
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

    public function map($profession): array
    {
        return [
            $profession->id,
            $profession->profession_name,
            $profession->admin_id,
            $profession->status ? 'Active' : 'Inactive',
            $profession->created_at->format('d-m-y'),
        ];
    }
}
