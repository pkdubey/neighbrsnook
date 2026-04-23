<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ExportDirectories implements FromCollection, WithHeadings
{
    protected $directories;

    public function __construct($directories)
    {
        $this->directories = $directories;
    }

    public function collection()
    {
        return $this->directories->map(function ($directory, $index) {
            return [
                '#'            => $index + 1,
                'Name'         => $directory->name,
                'Category'     => $directory->category->title ?? 'N/A',
                'Neighborhoods'=> $directory->neighborhoods->pluck('name')->join(', '),
                'Contact'      => $directory->contact_one,
            ];
        });
    }

    public function headings(): array
    {
        return [
            '#',
            'Name',
            'Category',
            'Neighborhoods',
            'Contact',
        ];
    }
}
