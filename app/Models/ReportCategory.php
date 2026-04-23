<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportCategory extends Model
{
    protected $table = 'report_category'; // custom table name

    protected $primaryKey = 'id';

  

    protected $fillable = [
        'name',
        'status',
        'is_delete',
    ];

     public function postReports()
    {
        return $this->hasMany(PostReport::class, 'report_cat_id', 'id');
    }
}
