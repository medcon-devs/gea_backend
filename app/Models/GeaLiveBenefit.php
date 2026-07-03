<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeaLiveBenefit extends Model
{
    protected $table = 'gea_live_benefits';

    protected $fillable = ['live_id','text','sort_order'];

    public function live()
    {
        return $this->belongsTo(GeaLive::class, 'live_id');
    }
}
