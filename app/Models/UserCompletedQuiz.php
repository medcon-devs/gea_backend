<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserCompletedQuiz extends Model
{
    protected $table = 'user_completed_quizes';

    protected $fillable = ['user_id','quiz_id','answers'];

    protected $casts = [
        'answers' => 'array', // ✅ array of strings
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function quiz()
    {
        return $this->belongsTo(Quiz::class, 'quiz_id');
    }
}
