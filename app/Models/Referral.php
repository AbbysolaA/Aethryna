<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Referral extends Model
{
    public const STATUSES = [
        'new'       => 'New',
        'contacted' => 'Contacted',
        'enrolled'  => 'Enrolled',
        'closed'    => 'Closed',
    ];

    /** Why a referral closed without enrolling. */
    public const OUTCOMES = [
        'no_response'  => 'No response after trying to reach them',
        'not_ready'    => 'Not ready yet, may come back',
        'not_eligible' => 'Not a fit for the programme',
        'declined'     => 'Decided not to join',
        'signposted'   => 'Signposted to another service',
        'duplicate'    => 'Duplicate referral',
    ];

    public const COHORTS = [
        'neet'     => 'Young person not in education, employment or training',
        'justice'  => 'Rebuilding after contact with the justice system',
        'returner' => 'Returning to work after a career break or caring',
        'unsure'   => 'Not sure yet',
    ];

    /** Days in a stage before the dashboard flags it. */
    public const STALE_DAYS = ['new' => 2, 'contacted' => 14];

    protected $fillable = [
        'referrer_name',
        'referrer_email',
        'referrer_organisation',
        'referrer_role',
        'is_self_referral',
        'referred_first_name',
        'referred_contact',
        'cohort',
        'context',
        'consent_confirmed',
        'source',
        'status',
        'assigned_to',
        'status_changed_at',
        'outcome',
        'next_step',
        'follow_up_on',
        'details_removed_at',
    ];

    protected $casts = [
        'is_self_referral' => 'boolean',
        'consent_confirmed' => 'boolean',
        'status_changed_at' => 'datetime',
        'follow_up_on' => 'date',
        'details_removed_at' => 'datetime',
    ];

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ReferralNote::class)->latest('id');
    }

    public function scopeOpen($query)
    {
        return $query->whereIn('status', ['new', 'contacted']);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function cohortLabel(): ?string
    {
        return $this->cohort ? (self::COHORTS[$this->cohort] ?? $this->cohort) : null;
    }

    public function outcomeLabel(): ?string
    {
        return $this->outcome ? (self::OUTCOMES[$this->outcome] ?? $this->outcome) : null;
    }

    public function inStageSince(): \Illuminate\Support\Carbon
    {
        return $this->status_changed_at ?? $this->created_at;
    }

    /** A follow-up date has passed, or the referral has sat in a stage too long. */
    public function isOverdue(): bool
    {
        if (! in_array($this->status, ['new', 'contacted'], true)) {
            return false;
        }

        if ($this->follow_up_on) {
            return $this->follow_up_on->lt(today());
        }

        $days = self::STALE_DAYS[$this->status] ?? null;

        return $days !== null && $this->inStageSince()->lt(now()->subDays($days));
    }

    /** The referred person's email, when that is what we were given and may use. */
    public function referredEmail(): ?string
    {
        return $this->consent_confirmed && filter_var($this->referred_contact, FILTER_VALIDATE_EMAIL)
            ? $this->referred_contact
            : null;
    }

    /** Who this is about, for lists: never more than their first name. */
    public function personLabel(): string
    {
        return $this->is_self_referral ? $this->referred_first_name.' (self-referral)' : $this->referred_first_name;
    }
}
