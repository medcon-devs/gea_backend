<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Radar extends Model
{
    protected $fillable = [
        'banner',
        'title',
        'content',
        'source_url',
        'published_at',
    ];

    protected $casts = [
        'published_at' => 'date',
    ];

    public function categories()
    {
        return $this->belongsToMany(
            Category::class,
            'radar_categories',
            'radar_id',
            'category_id'
        )->select('categories.id', 'categories.text');
    }
}
