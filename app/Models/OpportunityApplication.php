<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpportunityApplication extends Model
{
    protected $fillable = [
        'user_id', 'opportunity_id', 'full_name', 'email', 'phone',
        'experience_years', 'cover_letter', 'portfolio_url', 'cv_path',
        'status', 'notes', 'status_updated_at', 'applied_at',
    ];

    protected $casts = [
        'experience_years' => 'integer',
        'status_updated_at' => 'datetime',
        'applied_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function opportunity()
    {
        return $this->belongsTo(Opportunity::class);
    }
}