<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ConvertsNullToEmpty;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class QuestionFlow extends Model
{
    use HasFactory, ConvertsNullToEmpty;
    protected $fillable = [
        'question_id',
        'answer_id',
        'next_question_id'
    ];


    public function question()
    {
        return $this->belongsTo(Question::class, 'question_id');
    }

    public function answer()
    {
        return $this->belongsTo(Answer::class, 'answer_id');
    }

    public function nextQuestion()
    {
        return $this->belongsTo(Question::class, 'next_question_id');
    }
//     public function flows()
// {
//     return $this->hasMany(QuestionFlow::class, 'answer_id');
// }
}
