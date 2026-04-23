<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Illuminate\Support\Collection;

class ProductExport implements FromCollection, WithHeadings
{
    protected $products;

    public function __construct($products)
    {
        $this->products = $products;
    }

    public function collection()
    {
        return $this->products->map(function ($p, $index) {
            return [
                '#'             => $index + 1,
                'Product Title' => $p->p_title,
                'Neighborhood'  => $p->neighborhood->name ?? 'N/A',
                'Stock'         => $p->p_quantity,
                'Sale Type'     => ucfirst($p->sale_type),
                'Price'         => $p->sale_price,
                'Category'      => $p->category->name ?? 'N/A',
                'IMG Count'     => $p->images->count(),
                'Created By'    => $p->user->first_name,
                'Seller Name'   => $p->user->first_name ?? 'N/A',
                'Created At'    => $p->created_at->format('d-m-Y H:i:s'),
                'Updated At'    => $p->updated_at->format('d-m-Y H:i:s'),
                'Status'        => $p->p_status ? 'Active' : 'Inactive',
            ];
        });
    }

    public function headings(): array
    {
        return [
            '#',
            'Product Title',
            'Neighborhood',
            'Stock',
            'Sale Type',
            'Price',
            'Category',
            'IMG Count',
            'Created By',
            'Seller Name',
            'Created At',
            'Updated At',
            'Status',
        ];
    }
}
