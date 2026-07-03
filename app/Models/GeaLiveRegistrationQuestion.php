<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeaLiveRegistrationQuestion extends Model
{
    protected $table = 'gea_live_registration_questions';

    protected $fillable = [
        'live_id',
        'title',
        'id_value',
        'key',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function live()
    {
        return $this->belongsTo(GeaLive::class, 'live_id');
    }
}
