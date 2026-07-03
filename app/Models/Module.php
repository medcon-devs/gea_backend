<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    protected $fillable = [
        'course_id',
        'title',
        'description',
        'video',
        'thumbnail',
        'length',
        'sort_order'
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function userModules()
    {
        return $this->hasMany(UserModule::class);
    }

    public function learners()
    {
        return $this->belongsToMany(User::class, 'user_modules')
            ->withPivot('status')
            ->withTimestamps();
    }
}
