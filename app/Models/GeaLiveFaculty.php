<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeaLiveFaculty extends Model
{
    protected $table = 'gea_live_faculties';

    protected $fillable = ['live_id','faculty_id','sort_order'];

    public function live()
    {
        return $this->belongsTo(GeaLive::class, 'live_id');
    }

    public function faculty()
    {
        return $this->belongsTo(Faculty::class, 'faculty_id'); // make sure Faculty model exists
    }
}
