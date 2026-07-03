<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeaLiveRecording extends Model
{
    protected $table = 'gea_live_recordings';

    protected $fillable = [
        'live_id',
        'recording_url',
        'sort_order',
    ];

    public function live()
    {
        return $this->belongsTo(GeaLive::class, 'live_id');
    }
}
