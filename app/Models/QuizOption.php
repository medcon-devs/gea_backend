<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizOption extends Model
{
    protected $table = 'quiz_options';
    protected $fillable = ['quiz_id','option_text','sort_order','is_correct'];
    protected $casts = ['is_correct' => 'boolean'];

    public function quiz()
    {
        return $this->belongsTo(Quiz::class, 'quiz_id');
    }
}
