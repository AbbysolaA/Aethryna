<?php

namespace App\Support\Insights;

use App\Models\Assessment;
use App\Models\JobApplication;
use App\Models\PromptUnlock;
use App\Models\SessionRegistration;
use App\Models\SpeakerApplication;
use App\Models\User;
use App\Support\TrafficSource;
use Illuminate\Support\Collection;

/**
 * Funnels: how many people make it from one step to the next, filtered by
 * the channel that first brought them.
 *
 * Steps are only things the site records against a person's address. It
 * does not count page visits (no tracking cookies) or who attended a live
 * call, so neither appears as a step.
 *
 * A person's channel is where their first contact came from: the campaign
 * tag on the link if there was one, the site that referred them for prompt
 * unlocks, otherwise what they told us on the form.
 */
class Funnels
{
    public const FUNNELS = [
        'sessions' => ['Sessions funnel', 'From registering for a session to taking the next step with us.'],
        'prompts'  => ['Prompts funnel', 'From unlocking a session\'s prompts to joining the community.'],
    ];

    public static function build(string $funnel, ?string $channel): array
    {
        $funnel = array_key_exists($funnel, self::FUNNELS) ? $funnel : 'sessions';
        $people = $funnel === 'prompts' ? self::promptPeople() : self::sessionPeople();

        $channels = $people->groupBy('channel')->map->count()->sortDesc();
        $chosen = $channel && $channels->has($channel) ? $channel : null;
        $cohort = $chosen ? $people->where('channel', $chosen) : $people;

        $emails = $cohort->pluck('email');
        $steps = $funnel === 'prompts' ? self::promptSteps($emails) : self::sessionSteps($emails, $cohort);

        $top = max(1, $steps[0]['count'] ?? 1);
        foreach ($steps as $i => &$step) {
            $step['pct'] = (int) round($step['count'] / $top * 100);
            $prev = $i > 0 ? $steps[$i - 1]['count'] : null;
            $step['fromPrev'] = $prev && $step['nested'] ? (int) round($step['count'] / $prev * 100) : null;
        }

        return [
            'funnel'   => $funnel,
            'channels' => $channels,
            'channel'  => $chosen,
            'steps'    => $steps,
            'total'    => $people->count(),
        ];
    }

    /** One row per address that registered, with the channel of their first registration. */
    private static function sessionPeople(): Collection
    {
        return SessionRegistration::orderBy('created_at')->orderBy('id')
            ->get(['email', 'utm_source', 'referral_source', 'notes', 'panel_session_id', 'confirmation_sent_at', 'created_at'])
            ->groupBy(fn ($r) => strtolower($r->email))
            ->map(function ($rows, $email) {
                $first = $rows->first();

                return [
                    'email'     => $email,
                    'channel'   => self::registrationChannel($first),
                    'sessions'  => $rows->pluck('panel_session_id')->filter()->unique()->count(),
                    'confirmed' => $rows->contains(fn ($r) => $r->confirmation_sent_at !== null),
                    'imported'  => $rows->every(fn ($r) => str_starts_with((string) $r->notes, 'Imported')),
                ];
            })
            ->values();
    }

    private static function promptPeople(): Collection
    {
        return PromptUnlock::orderBy('created_at')->orderBy('id')->get()
            ->groupBy(fn ($u) => strtolower($u->email))
            ->map(fn ($rows, $email) => [
                'email'   => $email,
                'channel' => $rows->first()->sourceLabel(),
                'optedIn' => $rows->contains('opted_in', true),
                'since'   => $rows->first()->created_at,
            ])
            ->values();
    }

    public static function registrationChannel(SessionRegistration $r): string
    {
        if ($r->utm_source) {
            return TrafficSource::label($r->utm_source);
        }

        if (str_starts_with((string) $r->notes, 'Imported')) {
            return 'EmailOctopus import';
        }

        if (str_starts_with((string) $r->notes, 'Joined the waitlist')) {
            return 'Website waitlist';
        }

        return match ($r->referral_source) {
            'social_media'  => 'Social media (they said)',
            'word_of_mouth' => 'Word of mouth (they said)',
            'search_engine' => 'Search (they said)',
            null, ''        => 'Direct or unknown',
            default         => ucfirst(str_replace('_', ' ', $r->referral_source)).' (they said)',
        };
    }

    private static function sessionSteps(Collection $emails, Collection $cohort): array
    {
        $set = $emails->flip();
        $registered = $cohort->reject(fn ($p) => $p['imported']);

        return [
            self::step('In the bank', $cohort->count(), 'Registered, imported, joined the waitlist or asked for prompts.'),
            self::step('Registered for a session', $registered->where('sessions', '>', 0)->count(), 'Signed up on the site for at least one session.', true),
            self::step('Came back for another', $cohort->where('sessions', '>', 1)->count(), 'Registered for two or more sessions.', true),
            self::step('Unlocked prompts', self::countIn(PromptUnlock::pluck('email'), $set), 'Gave their details for a session\'s prompts.'),
            self::step('Took the assessment', self::countIn(self::assessmentEmails(), $set), 'Completed the career assessment.'),
            self::step('Applied or pitched', self::countIn(
                SpeakerApplication::pluck('email')->merge(JobApplication::pluck('email')), $set
            ), 'Pitched to speak or applied for a role.'),
        ];
    }

    private static function promptSteps(Collection $emails): array
    {
        $set = $emails->flip();

        return [
            self::step('Unlocked prompts', $emails->count(), 'Gave their details for a session\'s prompts.'),
            self::step('Joined the mailing list', self::countIn(PromptUnlock::where('opted_in', true)->pluck('email'), $set), 'Ticked the box to hear about future sessions.', true),
            self::step('Registered for a session', self::countIn(
                SessionRegistration::whereNotNull('panel_session_id')->pluck('email'), $set
            ), 'Signed up for a session, before or after.'),
            self::step('Took the assessment', self::countIn(self::assessmentEmails(), $set), 'Completed the career assessment.'),
        ];
    }

    /** Who finished the assessment: the address they gave it, or their account's. */
    private static function assessmentEmails(): Collection
    {
        return Assessment::where('status', 'completed')->whereNotNull('contact_email')->pluck('contact_email')
            ->merge(User::whereIn('id', Assessment::where('status', 'completed')->whereNotNull('user_id')->select('user_id'))->pluck('email'));
    }

    /**
     * $nested: everyone at this step was also at the one before, so "x% of
     * previous" means something. The later steps are separate things people
     * may do in any order, so they are shown against the whole cohort only.
     */
    private static function step(string $label, int $count, string $hint, bool $nested = false): array
    {
        return compact('label', 'count', 'hint', 'nested');
    }

    private static function countIn(Collection $emails, Collection $set): int
    {
        return $emails->map(fn ($e) => strtolower((string) $e))->unique()->filter(fn ($e) => $set->has($e))->count();
    }
}
