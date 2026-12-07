<?php

namespace App\Support\Campaigns;

use App\Mail\PromptsAvailable;
use App\Models\BroadcastSend;
use App\Models\PanelSession;
use App\Models\SessionRegistration;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Collection;

/**
 * "The prompts are up" for one session. Same records as panels:prompts-email.
 *
 * The command can announce several sessions in one email, recorded as
 * "prompts:a+b". Anyone who had a combined email that named this session
 * counts as having had this one, so nobody hears about the same prompts twice.
 */
class PromptsCampaign extends Campaign
{
    public function __construct(public readonly PanelSession $panel)
    {
    }

    public function key(): string
    {
        return 'prompts-'.$this->panel->slug;
    }

    public function title(): string
    {
        return 'Build it yourself: '.$this->panel->tagline;
    }

    public function kind(): string
    {
        return 'Prompts';
    }

    public function description(): string
    {
        $count = $this->memo('promptCount', fn () => $this->panel->prompts()->count());

        return 'Tells the registrations bank the '.$count.' prompt'.($count === 1 ? '' : 's')
            .' from '.$this->panel->tagline.' are on the session page.';
    }

    public function blocker(): ?string
    {
        return $this->memo('promptCount', fn () => $this->panel->prompts()->count()) > 0
            ? null
            : 'Add the prompts to the panel first: the email points straight to them.';
    }

    public function pending(): Collection
    {
        $sent = $this->sentEmails()->flip();

        return $this->bank()->reject(fn ($r) => $sent->has(strtolower($r->email)))->values();
    }

    public function sentEmails(): Collection
    {
        return $this->memo('sentEmails', function () {
            $slug = $this->panel->slug;

            return BroadcastSend::where('broadcast', 'like', 'prompts:%')->get(['broadcast', 'email'])
                ->filter(fn ($s) => in_array($slug, explode('+', substr($s->broadcast, strlen('prompts:'))), true))
                ->pluck('email')->map(fn ($e) => strtolower($e))->unique()->values();
        });
    }

    public function sentCount(): int
    {
        return $this->sentEmails()->count();
    }

    public function record(SessionRegistration $recipient): void
    {
        BroadcastSend::firstOrCreate([
            'broadcast' => 'prompts:'.$this->panel->slug,
            'email'     => strtolower($recipient->email),
        ]);
    }

    public function mailFor(SessionRegistration $recipient): Mailable
    {
        return new PromptsAvailable(collect([$this->panel]), $recipient->name ?? '');
    }

    public function editUrl(): ?string
    {
        return route('admin.panels.edit', $this->panel).'#prompts';
    }

    public function trackingCode(): ?string
    {
        return PromptsAvailable::trackingCode(collect([$this->panel]));
    }
}
