<?php

namespace App\Support\Campaigns;

use App\Mail\SpeakerPitchInvite;
use App\Models\SessionRegistration;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Collection;

/**
 * The pitch invite for people who offered to speak and heard nothing.
 * Same stamp as registrations:speaker-invite: speaker_invite_sent_at.
 *
 * New registrations get this automatically, so this only ever has the
 * occasional straggler in it, which is why it is on the board: it shows
 * up as ready when someone slips through.
 */
class SpeakerInviteCampaign extends Campaign
{
    public function key(): string
    {
        return 'speaker-invite';
    }

    public function title(): string
    {
        return 'You offered to speak: here is the next step';
    }

    public function kind(): string
    {
        return 'Speaker invite';
    }

    public function description(): string
    {
        return 'The pitch link, to registrants who ticked "I would like to speak" and were never followed up.';
    }

    public function blocker(): ?string
    {
        return null;
    }

    public function pending(): Collection
    {
        $stamped = $this->sentEmails()->flip();

        return SessionRegistration::where('wants_to_speak', true)
            ->orderByDesc('created_at')->orderByDesc('id')
            ->get()
            ->unique(fn ($r) => strtolower($r->email))
            ->reject(fn ($r) => $stamped->has(strtolower($r->email)))
            ->values();
    }

    public function sentEmails(): Collection
    {
        return $this->memo('sentEmails', fn () => SessionRegistration::whereNotNull('speaker_invite_sent_at')
            ->pluck('email')->map(fn ($e) => strtolower($e))->unique()->values());
    }

    public function sentCount(): int
    {
        return $this->sentEmails()->count();
    }

    public function record(SessionRegistration $recipient): void
    {
        SessionRegistration::whereRaw('lower(email) = ?', [strtolower($recipient->email)])
            ->update(['speaker_invite_sent_at' => now()]);
    }

    public function mailFor(SessionRegistration $recipient): Mailable
    {
        return new SpeakerPitchInvite($recipient->name ?? '', $recipient->speaker_topic);
    }

    public function editUrl(): ?string
    {
        return route('admin.speaker-applications.index');
    }
}
