<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Quiz extends Model
{
    protected $table = 'quizes'; // ← non-standard plural kept from your schema
    protected $fillable = ['course_id','question','sort_order'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function options()
    {
        return $this->hasMany(QuizOption::class, 'quiz_id');
    }

    public function completions()
    {
        return $this->hasMany(UserCompletedQuiz::class, 'quiz_id');
    }
}
