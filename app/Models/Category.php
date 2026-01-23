<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['text','sort_order'];

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'course_categories')
            ->withPivot('sort_order')
            ->withTimestamps();
    }

    public function mythbusters()
    {
        return $this->belongsToMany(
            Mythbuster::class,
            'mythbusters_categories',
            'category_id',
            'mythbusters_id'
        );
    }
}
