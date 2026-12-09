<?php

namespace App\Support\Insights;

use App\Models\JobApplication;
use App\Models\PanelSession;
use App\Models\Risk;
use App\Models\SafeguardingConcern;
use App\Models\SessionRegistration;
use App\Models\SpeakerApplication;
use App\Models\VolunteerEngagement;
use App\Support\Campaigns\Campaign;
use App\Support\Campaigns\Campaigns;

/**
 * "Needs attention": the things that go wrong quietly if nobody looks,
 * gathered from across the admin into one list, most urgent first.
 *
 * Each item is a sentence that says what is wrong and a link to where it
 * is fixed. Nothing here is new information; it is all on some other
 * screen already. The point is not having to open eight screens to find it.
 */
class Attention
{
    /** @return array<int, array{level:string,text:string,url:string,action:string}> */
    public static function items(): array
    {
        $items = [];

        $concerns = SafeguardingConcern::whereIn('status', ['new', 'acknowledged'])->count();
        if ($concerns) {
            $items[] = self::item('bad', $concerns.' open safeguarding '.($concerns === 1 ? 'concern' : 'concerns').'.', route('admin.safeguarding.index'), 'Review');
        }

        foreach (PanelSession::missingJoinLinkSoon() as $panel) {
            $items[] = self::item('bad', $panel->tagline.' starts '.$panel->event_date->format('D j M, g.ia').' with no joining link.', route('admin.panels.edit', $panel), 'Add link');
        }

        $unconfirmed = SessionRegistration::whereNotNull('panel_session_id')
            ->whereNull('confirmation_sent_at')
            ->where('waitlisted', false)
            ->where('created_at', '<', now()->subMinutes(30))
            ->where('created_at', '>', now()->subDays(14))
            ->count();
        if ($unconfirmed) {
            $items[] = self::item('warn', $unconfirmed.' recent '.($unconfirmed === 1 ? 'registration has' : 'registrations have').' no confirmation email recorded.', route('admin.registrations.index'), 'Check');
        }

        $noRecording = PanelSession::where('event_date', '<', now()->subHours(3))
            ->where('event_date', '>', now()->subDays(60))
            ->where(fn ($q) => $q->whereNull('recording_url')->orWhere('recording_url', ''))
            ->orderByDesc('event_date')->get();
        foreach ($noRecording as $panel) {
            $items[] = self::item('warn', $panel->tagline.' has happened but has no recording link yet.', route('admin.panels.edit', $panel), 'Add recording');
        }

        foreach (SpeakerTracker::gaps() as $gap) {
            $items[] = $gap;
        }

        // The mailing-list copy in EmailOctopus: people who did not reach it,
        // and the case where it is not connected at all on the live site.
        $unsynced = \App\Models\EmailSyncFailure::unresolved()->count();
        if ($unsynced) {
            $items[] = self::item('warn', $unsynced.' '.($unsynced === 1 ? 'person did' : 'people did').' not reach EmailOctopus.', route('admin.sync.index'), 'Retry');
        }
        if (app()->environment('production') && ! app(\App\Services\EmailOctopusService::class)->isConfigured()) {
            $items[] = self::item('warn', 'EmailOctopus is not connected, so new sign-ups are not reaching it.', route('admin.sync.index'), 'Check');
        }

        $overdue = Risk::where('status', '!=', 'closed')->whereNotNull('review_due')->whereDate('review_due', '<', now())->count();
        if ($overdue) {
            $items[] = self::item('warn', $overdue.' '.($overdue === 1 ? 'risk is' : 'risks are').' overdue for review.', route('admin.risks.index'), 'Review');
        }

        // Only sessions from the last six weeks: an unsent recap for a panel
        // from the summer is history, not a to-do. Older ones stay on the
        // Campaigns board.
        Campaigns::all()
            ->filter(fn (Campaign $c) => property_exists($c, 'panel')
                && $c->panel->event_date?->gt(now()->subWeeks(6))
                && $c->stage() === 'ready')
            ->each(function (Campaign $c) use (&$items) {
                $n = $c->pendingCount();
                $items[] = self::item('info', $n.' '.($n === 1 ? 'person has' : 'people have').' not had "'.$c->title().'".', route('admin.campaigns.show', $c->key()), 'Send');
            });

        $learners = (new \App\Support\Campaigns\CohortInviteCampaign())->pendingCount();
        if ($learners) {
            $items[] = self::item('info', $learners.' '.($learners === 1 ? 'person' : 'people').' showed interest in the programme (waitlist, or a learner or just curious on a sessions form) but '.($learners === 1 ? 'has' : 'have').' not applied.', route('admin.campaigns.show', \App\Mail\CohortInvite::TRACKING), 'Send');
        }

        $offers = (new \App\Support\Campaigns\SpeakerInviteCampaign())->pendingCount();
        if ($offers) {
            $items[] = self::item('info', $offers.' '.($offers === 1 ? 'person' : 'people').' offered to speak and have not had the pitch link.', route('admin.campaigns.show', 'speaker-invite'), 'Send');
        }

        // Referrals: real people waiting on us, so each overdue one by name,
        // ahead of everything but safeguarding and join links.
        foreach (\App\Models\Referral::open()->orderBy('created_at')->get()->filter->isOverdue() as $referral) {
            $items[] = self::item('bad', $referral->follow_up_on
                ? 'Follow-up with '.$referral->referred_first_name.' (referral) was due '.$referral->follow_up_on->format('j M').'.'
                : $referral->referred_first_name.'\'s referral has been '.strtolower($referral->statusLabel()).' for '
                    .$referral->inStageSince()->diffForHumans(['parts' => 1, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]).'.',
                route('admin.referrals.show', $referral), 'Open');
        }

        $unassigned = \App\Models\Referral::open()->whereNull('assigned_to')->get()->reject->isOverdue()->count();
        if ($unassigned) {
            $items[] = self::item('warn', $unassigned.' '.($unassigned === 1 ? 'referral has' : 'referrals have').' nobody following up.', route('admin.referrals.index'), 'Assign');
        }

        // Partner briefs that have sat in a stage too long, each by name.
        foreach (\App\Models\PartnerBrief::open()->orderBy('status_changed_at')->get()->filter->isStale() as $brief) {
            $wait = $brief->inStageSince()->diffForHumans(['parts' => 1, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]);
            $items[] = self::item('warn', match ($brief->status) {
                'new'          => $brief->organisation.'\'s brief has waited '.$wait.' for a first look.',
                'needs_answer' => $brief->organisation.' has not answered our question for '.$wait.'.',
                default        => $brief->organisation.'\'s brief has been ready to match for '.$wait.'.',
            }, route('admin.briefs.show', $brief), 'Open');
        }

        $freshBriefs = \App\Models\PartnerBrief::where('status', 'new')->get()->reject->isStale()->count();
        if ($freshBriefs) {
            $items[] = self::item('info', $freshBriefs.' new partner '.($freshBriefs === 1 ? 'brief' : 'briefs').' to look at.', route('admin.briefs.index'), 'Read');
        }

        $pitches = SpeakerApplication::where('status', 'new')->count();
        if ($pitches) {
            $items[] = self::item('info', $pitches.' speaker '.($pitches === 1 ? 'pitch' : 'pitches').' waiting for a reply.', route('admin.speaker-applications.index'), 'Read');
        }

        $jobs = JobApplication::where('status', 'new')->count();
        if ($jobs) {
            $items[] = self::item('info', $jobs.' new job '.($jobs === 1 ? 'application' : 'applications').'.', route('admin.job-applications.index'), 'Read');
        }

        $volunteers = VolunteerEngagement::where('status', 'applied')->count();
        if ($volunteers) {
            $items[] = self::item('info', $volunteers.' volunteer '.($volunteers === 1 ? 'application' : 'applications').' waiting on a decision.', route('admin.volunteers.index'), 'Decide');
        }

        $order = ['bad' => 0, 'warn' => 1, 'info' => 2];
        usort($items, fn ($a, $b) => $order[$a['level']] <=> $order[$b['level']]);

        return $items;
    }

    public static function item(string $level, string $text, string $url, string $action): array
    {
        return compact('level', 'text', 'url', 'action');
    }
}
