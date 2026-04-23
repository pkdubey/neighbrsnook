<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class NonRegExport implements FromCollection, WithHeadings
{
    protected $fidata;

    public function __construct($fidata)
    {
        $this->fidata = $fidata; // ✅ Fixed
    }

    public function collection()
    {
        return $this->fidata->map(function ($fidata, $key) {
            return [
                '#'            => $key + 1,
                'Name'         => $fidata->name ?? 'Unknown',
                'Number'       => $fidata->phone ?? '-',
                'Latest Status'=> $fidata->latestStatus->status ?? '-',
                'Created At'   => $fidata->created_at->format('d-m-Y'),
            ];
        });
    }

    public function headings(): array
    {
        return [
            '#',
            'Name',
            'Number',
            'Latest Status',
            'Created At',
        ];
    }
}
