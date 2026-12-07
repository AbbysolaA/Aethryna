<?php

namespace App\Support\Campaigns;

use App\Mail\PanelRecap;
use App\Models\PanelRecapSend;
use App\Models\PanelSession;
use App\Models\SessionRegistration;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Collection;

/** The watch-it-back email for one finished session. Same as panels:recap. */
class RecapCampaign extends Campaign
{
    public function __construct(public readonly PanelSession $panel)
    {
    }

    public function key(): string
    {
        return 'recap-'.$this->panel->slug;
    }

    public function title(): string
    {
        return 'Watch it back: '.$this->panel->tagline;
    }

    public function kind(): string
    {
        return 'Recap';
    }

    public function description(): string
    {
        return 'The recording of '.$this->panel->tagline
            .($this->panel->event_date ? ' ('.$this->panel->event_date->format('j M Y').')' : '')
            .', to everyone in the registrations bank.';
    }

    public function blocker(): ?string
    {
        return $this->panel->recording_url ? null : 'Add the recording link to the panel first: the email leads with it.';
    }

    public function pending(): Collection
    {
        $sent = $this->sentEmails()->flip();

        return $this->bank()->reject(fn ($r) => $sent->has(strtolower($r->email)))->values();
    }

    public function sentEmails(): Collection
    {
        return $this->memo('sentEmails', fn () => PanelRecapSend::where('panel_session_id', $this->panel->id)
            ->pluck('email')->map(fn ($e) => strtolower($e))->unique()->values());
    }

    public function sentCount(): int
    {
        return $this->sentEmails()->count();
    }

    public function record(SessionRegistration $recipient): void
    {
        PanelRecapSend::firstOrCreate([
            'panel_session_id' => $this->panel->id,
            'email'            => strtolower($recipient->email),
        ]);
    }

    public function mailFor(SessionRegistration $recipient): Mailable
    {
        $next = $this->memo('next', fn () => PanelSession::upcoming()->whereNotNull('event_date')->first());

        return new PanelRecap($this->panel, $recipient->name ?? '', $next);
    }

    public function editUrl(): ?string
    {
        return route('admin.panels.edit', $this->panel);
    }

    public function trackingCode(): ?string
    {
        return PanelRecap::trackingCode($this->panel);
    }
}
