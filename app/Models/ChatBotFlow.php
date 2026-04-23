<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ConvertsNullToEmpty;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ChatBotFlow extends Model
{
    use HasFactory, ConvertsNullToEmpty;

    protected $fillable = [
        'user_id',
        'question_id',
        'answer_id'
    ];

    public function user(){
       return $this->belongsTo(User::class, 'user_id');
    }

    public function question(){
        return $this->belongsTo(Question::class);
    }

    public function answer(){
        return $this->belongsTo(Answer::class);
    }
}
