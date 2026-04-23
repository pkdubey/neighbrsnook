<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class BusinessExport implements FromCollection, WithHeadings, WithMapping
{
    protected $datas;

    public function __construct($datas)
    {
        $this->datas = $datas;
    }

    /**
     * Ye actual data return karega
     */
    public function collection()
    {
        return $this->datas;
    }

    /**
     * Har row ka mapping (relations ka data safe handle karega)
     */
    public function map($biz): array
    {
        // Calculate stats (cached) per business
        $stats = Cache::remember(
            "business_file_stats_{$biz->id}_{$biz->updated_at->timestamp}",
            3600,
            function() use ($biz) {
                $imageCount = $biz->media->where('type', 'image')->count();
                $imageSize  = $biz->media
                    ->where('type', 'image')
                    ->reduce(function($carry, $img) {
                        return $carry + (Storage::disk('public')->exists($img->media_url)
                            ? Storage::disk('public')->size($img->media_url)
                            : 0);
                    }, 0);

                $docCount = $biz->documents->count();
                $docSize  = $biz->documents
                    ->reduce(function($carry, $doc) {
                        return $carry + (Storage::disk('public')->exists($doc->doc)
                            ? Storage::disk('public')->size($doc->doc)
                            : 0);
                    }, 0);

                return [
                    'images' => [
                        'count'   => $imageCount,
                        'size_mb' => $imageSize ? round($imageSize / 1048576, 2) : 0,
                    ],
                    'documents' => [
                        'count'   => $docCount,
                        'size_mb' => $docSize ? round($docSize / 1048576, 2) : 0,
                    ],
                ];
            }
        );

        // Format stats for export
        $img = $stats['images'];
        $doc = $stats['documents'];

        $imgLabel = "Images: {$img['count']} | Size: " .
            ($img['size_mb'] > 0 ? "{$img['size_mb']} MB" : 'N/A');

        $docLabel = "Documents: {$doc['count']} | Size: " .
            ($doc['size_mb'] > 0 ? "{$doc['size_mb']} MB" : 'N/A');

        return [
            $biz->id,
            $biz->name ?? '-',
            trim(($biz->user->first_name ?? '-') . ' ' . ($biz->user->last_name ?? '')),
            $biz->category->title ?? '-',
            $biz->neighborhood->name ?? '-',
            $biz->city->name ?? '-',
            $biz->weeklyOffs->count()
                ? $biz->weeklyOffs->pluck('day_of_week')->implode(', ')
                : 'N/A',
            $biz->status == 1 ? 'Active' : 'Pending',
            $imgLabel,
            $docLabel,
            $biz->updated_at 
                ? $biz->updated_at->format('Y-m-d H:i') 
                : '-',
            $biz->created_at 
                ? $biz->created_at->format('Y-m-d H:i') 
                : '-',
        ];
    }

    /**
     * Excel headings
     */
    public function headings(): array
    {
        return [
            'ID',
            'Business Name',
            'Owner Name',
            'Category',
            'Neighborhood',
            'City',
            'Weekly Off(s)',
            'Status',
			'Media',
			'Documents',
            'Updated At',
            'Created At',
        ];
    }
}
