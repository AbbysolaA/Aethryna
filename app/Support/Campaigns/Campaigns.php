<?php

namespace App\Support\Campaigns;

use App\Models\PanelSession;
use Illuminate\Support\Collection;

/** Every campaign the board shows, built from the sessions in the database. */
class Campaigns
{
    /** @return Collection<int, Campaign> */
    public static function all(): Collection
    {
        // Sessions that have happened, newest first: those are the ones with
        // a recording to send or prompts to announce.
        $panels = PanelSession::withCount('prompts')
            ->where(fn ($q) => $q->where('status', 'past')->orWhere('event_date', '<', now()))
            ->orderByDesc('event_date')
            ->get();

        $campaigns = collect();

        foreach ($panels as $panel) {
            $campaigns->push(new RecapCampaign($panel));
            $campaigns->push(new PromptsCampaign($panel));
        }

        // Prompts can go up for a session before it has happened.
        PanelSession::withCount('prompts')->whereNotIn('id', $panels->pluck('id'))->get()
            ->filter(fn ($p) => $p->prompts_count > 0)
            ->each(fn ($p) => $campaigns->push(new PromptsCampaign($p)));

        $campaigns->push(new CohortInviteCampaign());
        $campaigns->push(new SpeakerInviteCampaign());

        return $campaigns->values();
    }

    public static function find(string $key): ?Campaign
    {
        if ($key === 'speaker-invite') {
            return new SpeakerInviteCampaign();
        }

        if ($key === \App\Mail\CohortInvite::TRACKING) {
            return new CohortInviteCampaign();
        }

        foreach (['recap-' => RecapCampaign::class, 'prompts-' => PromptsCampaign::class] as $prefix => $class) {
            if (str_starts_with($key, $prefix)) {
                $panel = PanelSession::where('slug', substr($key, strlen($prefix)))->first();

                return $panel ? new $class($panel) : null;
            }
        }

        return null;
    }
}
