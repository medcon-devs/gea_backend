<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeaLiveRegistration extends Model
{
    protected $table = 'gea_live_registrations';

    protected $fillable = [
        'live_id','user_id','status','registered_at',
        'ms_registration_id','ms_join_web_url','ms_registrant_email','ms_registrant_payload',
        'answers',
    ];

    protected $casts = [
        'registered_at' => 'datetime',
        'ms_registrant_payload' => 'array',
        'answers' => 'array',
    ];

    public function live()
    {
        return $this->belongsTo(GeaLive::class, 'live_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
