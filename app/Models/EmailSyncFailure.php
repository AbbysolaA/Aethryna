<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A contact that did not reach EmailOctopus. See EmailOctopusService. */
class EmailSyncFailure extends Model
{
    protected $fillable = ['email', 'fields', 'tags', 'reason', 'attempts', 'resolved_at'];

    protected $casts = ['fields' => 'array', 'tags' => 'array', 'resolved_at' => 'datetime'];

    public function scopeUnresolved($query)
    {
        return $query->whereNull('resolved_at');
    }
}
