<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeaLive extends Model
{
    protected $table = 'gea_lives';

    protected $fillable = [
        'title',
        'thumbnail',
        'start_at',
        'end_at',
        'location',
        'short_desc',
        'desc_html',
        'ms_provider',
        'ms_webinar_id',
        'ms_registration_portal_url',
        'ms_event_payload',
        'status',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'ms_event_payload' => 'array',
    ];

    public function benefits()
    {
        return $this->hasMany(GeaLiveBenefit::class, 'live_id')->orderBy('sort_order');
    }

    public function faculties()
    {
        return $this->hasMany(GeaLiveFaculty::class, 'live_id')->orderBy('sort_order');
    }

    public function registrations()
    {
        return $this->hasMany(GeaLiveRegistration::class, 'live_id');
    }

    public function recordings()
    {
        return $this->hasMany(GeaLiveRecording::class, 'live_id')
            ->orderBy('sort_order');
    }

    public function registrationQuestions()
    {
        return $this->hasMany(GeaLiveRegistrationQuestion::class, 'live_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
