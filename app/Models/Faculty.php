<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Faculty extends Model
{
    protected $fillable = ['name','speciality','place_of_work','location','image'];

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'course_faculties')
            ->withPivot('sort_order')
            ->withTimestamps();
    }
}
