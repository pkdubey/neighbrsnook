<?php

namespace App\Exports;

use App\Models\Neighborhood;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class NeighborhoodExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    protected $type;

    public function __construct($type = 'all')
    {
        $this->type = $type;
    }

    public function collection()
    {
        $query = Neighborhood::with([
            'city',
            'state',
            'creator',
            'updater',
            'users',
            'defaultNearbyNeighborhoods.defaultNearby',
        ])->select(
            'id',
            'name',
            'primary_radius',
            'secondary_radius',
            'status',
            'city_id',
            'state_id',
            'pincode',
            'created_by',
            'updated_by',
            'created_at',
            'updated_at'
        );

        return $query->get()->map(function ($n) {
            return [
                'ID'            => $n->id,
                'Nhood_Name'    => $n->name,
                'Mbrs#'         => $n->users->count(),
                'Radius'        => $n->primary_radius,
                'Nearby_Radius' => $n->secondary_radius,
                'Status'        => $n->status ? 'Active' : 'Inactive',
                'Views'         => 'View', // you can keep static if required
                'Delete'        => 'Delete', // or leave blank
                'Nearby#'       => $n->defaultNearbyNeighborhoods->count(),
                'Nearby_Name'   => $n->defaultNearbyNeighborhoods
                    ->map(fn($d) => $d->defaultNearby->name ?? '')
                    ->filter()
                    ->implode(', '),
                'City'          => optional($n->city)->name,
                'State'         => optional($n->state)->name,
                'Pin Code'      => $n->pincode,
                'Created_by'    => optional($n->creator)->name,
                'Updated_by'    => optional($n->updater)->name,
                'Created_at'    => optional($n->created_at)->format('d-m-Y H:i:s'),
                'Updated_at'    => optional($n->updated_at)->format('d-m-Y H:i:s'),
            ];
        });
    }

    public function headings(): array
    {
        return [
            'ID',
            'Nhood_Name',
            'Mbrs#',
            'Radius',
            'Nearby_Radius',
            'Status',
            'Views',
            'Delete',
            'Nearby#',
            'Nearby_Name',
            'City',
            'State',
            'Pin Code',
            'Created_by',
            'Updated_by',
            'Created_at',
            'Updated_at',
        ];
    }
}
