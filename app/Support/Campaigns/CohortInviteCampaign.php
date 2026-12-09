<?php

namespace App\Support\Campaigns;

use App\Mail\CohortInvite;
use App\Models\BroadcastSend;
use App\Models\SessionRegistration;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Collection;

/**
 * "Looking for the programme?" to everyone who registered for the sessions
 * as a learner or career changer, or just curious, and has not applied (no account with that
 * address). Many were trying to join the cohort and used the wrong form.
 */
class CohortInviteCampaign extends Campaign
{
    public function key(): string
    {
        return CohortInvite::TRACKING;
    }

    public function title(): string
    {
        return 'Looking for the free digital skills programme?';
    }

    public function kind(): string
    {
        return 'Cohort invite';
    }

    public function description(): string
    {
        return 'To people who registered for the sessions as a learner or career changer, or just curious, and have not applied: the cohort is a separate application, with the link to apply.';
    }

    public function blocker(): ?string
    {
        return null;
    }

    public function pending(): Collection
    {
        $applied = User::pluck('email')->map(fn ($e) => strtolower($e))->flip();
        $sent = $this->sentEmails()->flip();

        return self::audience()
            ->orderByDesc('created_at')->orderByDesc('id')
            ->get()
            ->unique(fn ($r) => strtolower($r->email))
            ->reject(fn ($r) => $applied->has(strtolower($r->email)) || $sent->has(strtolower($r->email)))
            ->values();
    }

    /**
     * Who chose "a learner or career changer" or "just curious" on a
     * sessions form. "Curious" is also what the site files imports, waitlist
     * sign-ups, prompt opt-ins and some Discovery Session bookings under, and
     * none of those people chose it, so they are left out.
     */
    public static function audience()
    {
        return SessionRegistration::query()
            ->where(fn ($q) => $q->where('interest_type', 'learner')
                ->orWhere(fn ($c) => $c->where('interest_type', 'curious')
                    ->where(fn ($n) => $n->whereNull('notes')->orWhere(fn ($m) => $m
                        ->where('notes', 'not like', 'Imported%')
                        ->where('notes', 'not like', 'Joined the waitlist%')
                        ->where('notes', 'not like', 'Asked for the prompts%')))
                    ->where(fn ($r) => $r->whereNull('referral_source')->orWhere('referral_source', '!=', 'Discovery Session page'))));
    }

    public function sentEmails(): Collection
    {
        return $this->memo('sentEmails', fn () => BroadcastSend::where('broadcast', CohortInvite::TRACKING)
            ->pluck('email')->map(fn ($e) => strtolower($e))->unique()->values());
    }

    public function sentCount(): int
    {
        return $this->sentEmails()->count();
    }

    public function record(SessionRegistration $recipient): void
    {
        BroadcastSend::firstOrCreate(['broadcast' => CohortInvite::TRACKING, 'email' => strtolower($recipient->email)]);
    }

    public function mailFor(SessionRegistration $recipient): Mailable
    {
        return new CohortInvite($recipient->name ?? '');
    }

    public function editUrl(): ?string
    {
        return route('admin.registrations.index', ['joining' => 'learner']);
    }

    public function trackingCode(): ?string
    {
        return CohortInvite::TRACKING;
    }
}
