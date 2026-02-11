<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $fillable = [
        'title',
        'accredite',
        'small_thumbnail',
        'big_thumbnail',
        'certificate',
        'certificate_thumbnail',
        'cme_point',
        'interoduction',
        'target_audience',

        // ✅ certificate layout
        'certificate_name_x',
        'certificate_name_y',
        'certificate_name_font_size',
        'certificate_name_align',
        'certificate_name_page',
    ];

    public function modules()
    {
        return $this->hasMany(Module::class);
    }

    public function lectures()
    {
        return $this->hasMany(Lecture::class);
    }

    public function benefits()
    {
        return $this->hasMany(CourseBenefit::class);
    }

    public function faculties()
    {
        return $this->belongsToMany(Faculty::class, 'course_faculties')
            ->withPivot('sort_order')
            ->withTimestamps();
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'course_categories')
            ->withPivot('sort_order')
            ->withTimestamps();
    }

    public function quizes()
    {
        return $this->hasMany(Quiz::class, 'course_id');
    }

    public function enrollments()
    {
        return $this->hasMany(UserCourse::class);
    }

    public function userCourses()
    {
        return $this->hasMany(UserCourse::class);
    }
}
