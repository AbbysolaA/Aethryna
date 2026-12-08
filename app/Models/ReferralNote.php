<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of a referral's history: a note, an email sent, or a change. */
class ReferralNote extends Model
{
    protected $fillable = ['referral_id', 'user_id', 'kind', 'subject', 'body'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
