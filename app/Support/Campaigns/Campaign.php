<?php

namespace App\Support\Campaigns;

use App\Models\CampaignRun;
use App\Models\PromptUnlock;
use App\Models\SessionRegistration;
use App\Models\SpeakerApplication;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Collection;

/**
 * One email that goes to many people from the Campaigns page.
 *
 * Each kind says who it is for, who has already had it, and what to send.
 * "Already had it" reads the same per-address records the artisan commands
 * write, so sending from the page and from the command line are one history:
 * nobody gets the same email twice whichever way it went.
 */
abstract class Campaign
{
    /** Stable identifier, used in URLs and on CampaignRun. */
    abstract public function key(): string;

    abstract public function title(): string;

    /** "Recap", "Prompts", "Speaker invite". */
    abstract public function kind(): string;

    abstract public function description(): string;

    /** Why it cannot be sent yet, in words that say what to do; null when it can. */
    abstract public function blocker(): ?string;

    /** Everyone still to get it, one row per address, newest registration's name. */
    abstract public function pending(): Collection;

    /** How many addresses have had it. */
    abstract public function sentCount(): int;

    /** Record that this address has had it. Called before sending. */
    abstract public function record(SessionRegistration $recipient): void;

    abstract public function mailFor(SessionRegistration $recipient): Mailable;

    /** The admin link to the thing the email is about, if any. */
    public function editUrl(): ?string
    {
        return null;
    }

    /** The utm_campaign value its links carry, for the funnels. */
    public function trackingCode(): ?string
    {
        return null;
    }

    /** The emails that have had it, lowercased. */
    abstract public function sentEmails(): Collection;

    /** A sample of the email, for the preview pane and the test send. */
    public function preview(string $name = 'Abisola Areola'): Mailable
    {
        $sample = new SessionRegistration(['name' => $name, 'email' => 'preview@example.org']);

        return $this->mailFor($sample);
    }

    /**
     * The board column: draft (cannot go yet), ready, sending or sent.
     * New contacts arriving after a send move it back to ready.
     */
    public function stage(): string
    {
        if ($this->activeRun()) {
            return 'sending';
        }

        if ($this->blocker()) {
            return 'draft';
        }

        if ($this->pendingCount() > 0) {
            return 'ready';
        }

        return $this->sentCount() > 0 ? 'sent' : 'draft';
    }

    public function pendingCount(): int
    {
        return $this->memo('pendingCount', fn () => $this->pending()->count());
    }

    public function activeRun(): ?CampaignRun
    {
        return $this->memo('activeRun', fn () => CampaignRun::where('campaign_key', $this->key())->active()->latest('id')->first());
    }

    public function runs(): Collection
    {
        return CampaignRun::with('starter')->where('campaign_key', $this->key())->latest('id')->get();
    }

    /**
     * What people did after getting it, matched by their own address rather
     * than by tracking pixels: unlocked prompts, registered for a session, or
     * pitched to speak, after the first send.
     *
     * @return array<string, int>
     */
    public function responses(): array
    {
        return $this->memo('responses', function () {
            $since = CampaignRun::where('campaign_key', $this->key())->oldest('id')->value('created_at');
            $emails = $this->sentEmails();

            if (! $since || $emails->isEmpty()) {
                return ['unlocked' => 0, 'registered' => 0, 'pitched' => 0];
            }

            $count = fn ($query) => $query->where('created_at', '>=', $since)
                ->pluck('email')
                ->map(fn ($e) => strtolower($e))
                ->unique()
                ->intersect($emails)
                ->count();

            return [
                'unlocked'   => $count(PromptUnlock::query()),
                'registered' => $count(SessionRegistration::query()),
                'pitched'    => $count(SpeakerApplication::query()),
            ];
        });
    }

    /** The registrations bank, one row per address, newest name wins. */
    protected function bank(): Collection
    {
        return SessionRegistration::orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->unique(fn ($r) => strtolower($r->email))
            ->values();
    }

    private array $memo = [];

    protected function memo(string $key, callable $fn): mixed
    {
        return array_key_exists($key, $this->memo) ? $this->memo[$key] : ($this->memo[$key] = $fn());
    }

    /** Forget cached counts, after sending a batch. */
    public function fresh(): static
    {
        $this->memo = [];

        return $this;
    }
}
