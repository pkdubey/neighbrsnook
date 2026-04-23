<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ConvertsNullToEmpty;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Answer extends Model
{
    use HasFactory, ConvertsNullToEmpty;

    protected $fillable = [
        'question_id',
        'answer'
    ];

    public function question(){
        return $this->belongsTo(Question::class);
    }

    public function flows(){
        return $this->hasMany(QuestionFlow::class, 'answer_id');
    }
}
