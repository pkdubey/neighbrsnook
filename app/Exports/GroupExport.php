<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class GroupExport implements FromCollection, WithHeadings
{
    protected $groups;

    public function __construct($groups)
    {
        $this->groups = $groups;
    }

    public function collection()
    {
        return $this->groups->map(function ($group, $key) {
            return [
                '#'            => $key + 1,
                'Group Name'   => $group->name,
                'Created By'   => ($group->creator->first_name ?? '-') . ' ' . ($group->creator->last_name ?? ''),
                'Join Type'    => ucfirst($group->join_type),
                'Neighborhood' => $group->neighborhood->name ?? '-',
                'Members'      => $group->members->count(),
                'Created At'   => $group->created_at->format('d-m-Y'),
            ];
        });
    }

    public function headings(): array
    {
        return [
            '#',
            'Group Name',
            'Created By',
            'Join Type',
            'Neighborhood',
            'Members',
            'Created At',
        ];
    }
}
