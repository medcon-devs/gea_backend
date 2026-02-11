<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mythbuster extends Model
{
    protected $fillable = [
        'title',
        'short_desc',
        'overview',
        'video',
        'small_thumbnail',
        'big_thumbnail',
    ];

    public function categories()
    {
        return $this->belongsToMany(
            Category::class,
            'mythbusters_categories',
            'mythbusters_id',
            'category_id'
        );
    }
}
