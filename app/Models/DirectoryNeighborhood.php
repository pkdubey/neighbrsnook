<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DirectoryNeighborhood extends Model
{
    protected $table = 'directory_neighborhood';

    protected $fillable = [
        'directory_id',
        'neighborhood_id',
    ];

    public $timestamps = true;

    public function directory()
    {
        return $this->belongsTo(Directory::class, 'directory_id');
    }

    public function neighborhood()
    {
        return $this->belongsTo(Neighborhood::class, 'neighborhood_id');
    }
}
