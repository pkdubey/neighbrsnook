<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class PostExport implements FromCollection, WithHeadings
{
    protected $posts;

    public function __construct($posts)
    {
        $this->posts = $posts;
    }

    public function collection()
    {
        return $this->posts->map(function ($post) {
            return [
                'User'         => ($post->user->first_name ?? 'Unknown') . ' ' . ($post->user->last_name ?? ''),
                'Created On'   => $post->created_at->format('d-m-Y'),
                'Message'      => $post->message,
                'Neighborhood' => $post->user->Neighborhood->name ?? 'Not Found',
                'Images Count' => $post->images->count(),
                'Images Size'  => $post->images->sum('image_size') . ' KB',
                'Videos Count' => $post->videos->count(),
                'Videos Size'  => $post->videos->sum('video_size') . ' KB',
                'Likes'        => $post->interactions->where('like_status', 1)->count(),
                'Comments'     => $post->comments->count(),
            ];
        });
    }

    public function headings(): array
    {
        return [
            'User',
            'Created On',
            'Message',
            'Neighborhood',
            'Images Count',
            'Images Size',
            'Videos Count',
            'Videos Size',
            'Likes',
            'Comments'
        ];
    }
}
