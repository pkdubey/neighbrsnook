<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ConvertsNullToEmpty;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Question extends Model
{
    
    use HasFactory, ConvertsNullToEmpty;

    protected $fillable = [
        'question',
        'is_start',
        'is_end'
    ];

    protected $casts = [
        'is_start' => 'boolean',
        'is_end' => 'boolean',
    ];

    public function answers(){
        return $this->hasMany(Answer::class);
    }

    public function flows(){
        return $this->hasMany(QuestionFlow::class, 'question_id')
         ->with('nextQuestion');
    }
//     public function flows()
// {
//     return $this->hasMany(QuestionFlow::class, 'answer_id')
//                 ->with('nextQuestion');
// }
}
