<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One press of "Send" on the Campaigns page. See campaigns:send. */
class CampaignRun extends Model
{
    protected $fillable = ['campaign_key', 'title', 'status', 'total', 'sent', 'failed', 'started_by', 'finished_at'];

    protected $casts = ['finished_at' => 'datetime'];

    public function starter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['queued', 'sending']);
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['queued', 'sending'], true);
    }

    public function progress(): int
    {
        return $this->total > 0 ? (int) min(100, round(($this->sent + $this->failed) / $this->total * 100)) : 0;
    }
}
