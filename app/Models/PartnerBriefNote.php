<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of a brief's history: a note, an email sent, or a change. */
class PartnerBriefNote extends Model
{
    protected $fillable = ['partner_brief_id', 'user_id', 'kind', 'subject', 'body'];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
