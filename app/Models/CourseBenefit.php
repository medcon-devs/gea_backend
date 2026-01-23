<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseBenefit extends Model
{
    protected $table = 'course_benefits';

    protected $fillable = ['course_id','text','sort_order'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    
}
