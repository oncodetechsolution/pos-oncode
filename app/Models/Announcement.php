<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Announcement extends Model
{
    protected $fillable = [
        'title',
        'body',
        'level',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function reads()
    {
        return $this->hasMany(AnnouncementRead::class);
    }

    
    public function scopeVisibleGlobally($query)
    {
        $now = now();

        return $query->where('is_active', true)
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }


    /**
     * Helper to determine if a given announcement is read for current context.
     */
    /**
     * Helper to determine if the current logged-in user has read this announcement.
     * This is much cleaner than calculating it in the view.
     */
    public function isRead(): bool
    {
        // If no user is logged in, it can't be read.
        if (!Auth::check()) {
            return false;
        }
        
        // Use the 'reads' relationship that's already loaded to avoid extra queries.
        // The 'first()' check is efficient.
        return $this->reads->where('user_id', Auth::id())->first() !== null;
    }
}
