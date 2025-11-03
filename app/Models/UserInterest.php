<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserInterest extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'user_interests';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'live_webinars',
        'cme_credits',
        'research_collaborations',
        'clinical_case_discussions',
        'study_resources',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'live_webinars'             => 'boolean',
        'cme_credits'               => 'boolean',
        'research_collaborations'  => 'boolean',
        'clinical_case_discussions'=> 'boolean',
        'study_resources'          => 'boolean',
    ];

    /**
     * Inverse one-to-one relation with user.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
