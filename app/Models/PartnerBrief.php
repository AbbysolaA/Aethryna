<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A brief a partner sent from /partners, and where it has got to. */
class PartnerBrief extends Model
{
    public const STATUSES = [
        'new'          => 'New',
        'needs_answer' => 'Needs an answer',
        'ready'        => 'Ready to match',
        'matched'      => 'Matched',
        'declined'     => 'Declined',
    ];

    /** Days a brief can sit in a stage before the dashboard flags it. */
    public const STALE_DAYS = ['new' => 3, 'needs_answer' => 7, 'ready' => 7];

    protected $fillable = [
        'organisation', 'contact_name', 'email', 'requested_track', 'message',
        'status', 'matched_track', 'cohort', 'reviewer_id', 'open_question',
        'utm_source', 'utm_medium', 'utm_campaign', 'status_changed_at',
    ];

    protected $casts = ['status_changed_at' => 'datetime'];

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(PartnerBriefNote::class)->latest('id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    /** When it entered its current stage. */
    public function inStageSince(): \Illuminate\Support\Carbon
    {
        return $this->status_changed_at ?? $this->created_at;
    }

    /** Sitting in an open stage longer than it should. */
    public function isStale(): bool
    {
        $days = self::STALE_DAYS[$this->status] ?? null;

        return $days !== null && $this->inStageSince()->lt(now()->subDays($days));
    }

    public function scopeOpen($query)
    {
        return $query->whereIn('status', ['new', 'needs_answer', 'ready']);
    }

    /** The tracks a brief can be matched to: the ones taking learners. */
    public static function tracks(): array
    {
        try {
            $names = Pathway::active()->where('is_pilot', true)->orderBy('name')->pluck('name')->all();
        } catch (\Throwable) {
            $names = [];
        }

        return $names ?: [
            'Data and AI Analytics', 'Product Design and Marketing', 'Product Management',
            'Project Management and Delivery', 'Software Development',
        ];
    }
}
