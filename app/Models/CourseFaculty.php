<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseFaculty extends Model
{
    protected $table = 'course_faculties';
    protected $fillable = ['course_id','faculty_id','sort_order'];
}
