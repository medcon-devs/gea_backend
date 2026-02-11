<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserCourse extends Model
{
    protected $table = 'user_courses';

    protected $fillable = [
        'user_id',
        'course_id',
        'status',
        'user_score',
        'certificate_url',
        'enrolled_at',
        'started_at',
        'completed_at',
        'bookmarked_at',
    ];

    protected $casts = [
        'status'       => 'integer',
        'enrolled_at'  => 'datetime',
        'started_at'   => 'datetime',
        'completed_at' => 'datetime',
        'bookmarked_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }
}
