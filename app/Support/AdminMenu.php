<?php

namespace App\Support;

use App\Models\JobApplication;
use App\Models\Risk;
use App\Models\SafeguardingConcern;
use App\Models\SpeakerApplication;
use App\Models\User;
use App\Models\VolunteerEngagement;

/**
 * Every admin destination, defined once: the sidebar, the "Go to" menu and
 * the ⌘K palette all read from here, so a new screen appears everywhere by
 * adding one row.
 *
 * Filtered by role. The narrow roles (editor, safeguarding lead) hold one
 * corner of the admin each, so their menu offers that corner and nothing
 * else; links that would 403 are not navigation.
 */
class AdminMenu
{
    /** Admin screens render inside the app shell rather than the public site. */
    public static function shellActive(): bool
    {
        return config('admin.shell', true) && auth()->check() && request()->routeIs('admin.*');
    }

    /**
     * @return array<string, array<int, array{route:string,label:string,match:string,icon:string,badge:?int}>>
     */
    public static function sections(?User $user = null, bool $withBadges = false): array
    {
        $user ??= auth()->user();

        $badges = $withBadges && $user?->isAdmin() ? self::badges() : [];
        $item = fn (string $route, string $label, string $match, string $icon) => [
            'route' => $route, 'label' => $label, 'match' => $match, 'icon' => $icon, 'badge' => $badges[$route] ?? null,
        ];

        $sections = [
            'Sessions' => [
                $item('admin.campaigns.index', 'Campaigns', 'admin.campaigns.*', 'fa-paper-plane'),
                $item('admin.panels.index', 'Panels', 'admin.panels.*', 'fa-microphone-lines'),
                $item('admin.speakers.tracker', 'Speaker tracker', 'admin.speakers.tracker', 'fa-list-check'),
                $item('admin.speakers.index', 'Speakers', 'admin.speakers.*', 'fa-user-tie'),
                $item('admin.speaker-applications.index', 'Speaker pitches', 'admin.speaker-applications.*', 'fa-hand'),
                $item('admin.registrations.index', 'Registrations', 'admin.registrations.*', 'fa-clipboard-list'),
            ],
            'Partners' => [
                $item('admin.briefs.index', 'Briefs', 'admin.briefs.*', 'fa-handshake'),
                $item('admin.referrals.index', 'Referrals', 'admin.referrals.*', 'fa-people-arrows'),
            ],
            'Insights' => [
                $item('admin.insights.audience', 'Audience retention', 'admin.insights.audience', 'fa-table-cells'),
                $item('admin.insights.funnels', 'Funnels', 'admin.insights.funnels', 'fa-filter'),
                $item('admin.reports', 'Reports', 'admin.reports', 'fa-chart-column'),
            ],
            'Assessment' => [
                $item('admin.assessments.index', 'Assessments', 'admin.assessments.*', 'fa-brain'),
                $item('admin.content', 'Questions & pathways', 'admin.content*', 'fa-sliders'),
            ],
            'People' => [
                $item('admin.users', 'Users', 'admin.users*', 'fa-users'),
                $item('admin.staff.index', 'Staff & access', 'admin.staff.*', 'fa-user-shield'),
                $item('admin.volunteers.index', 'Volunteers', 'admin.volunteers.*', 'fa-hands-helping'),
                $item('admin.volunteer-roles.index', 'Positions', 'admin.volunteer-roles.*', 'fa-briefcase'),
                $item('admin.job-applications.index', 'Job applications', 'admin.job-applications.*', 'fa-file-signature'),
                $item('admin.volunteer-documents.index', 'Onboarding pack', 'admin.volunteer-documents.*', 'fa-folder-open'),
            ],
            'Site' => [
                $item('admin.posts.index', 'Blog posts', 'admin.posts.*', 'fa-pen-nib'),
                $item('admin.sync.index', 'Mailing list sync', 'admin.sync.*', 'fa-rotate'),
            ],
            'Governance' => [
                $item('admin.risks.index', 'Risks', 'admin.risks.*', 'fa-clipboard-check'),
                $item('admin.safeguarding.index', 'Safeguarding', 'admin.safeguarding.*', 'fa-shield-halved'),
            ],
        ];

        if ($user && ! $user->isAdmin()) {
            foreach ($sections as $group => $items) {
                $sections[$group] = array_values(array_filter($items, fn ($i) => match (true) {
                    $user->isEditor()           => str_starts_with($i['match'], 'admin.posts.'),
                    $user->isSafeguardingLead() => str_starts_with($i['match'], 'admin.safeguarding.'),
                    default                     => false,
                }));
            }
            $sections = array_filter($sections);
        }

        return $sections;
    }

    /** [group, item] for the current route, or [null, null]. */
    public static function current(array $sections): array
    {
        foreach ($sections as $group => $items) {
            foreach ($items as $item) {
                if (request()->routeIs($item['match'])) {
                    return [$group, $item];
                }
            }
        }

        return [null, null];
    }

    /** Counts worth a red dot in the sidebar: things waiting on a person. */
    private static function badges(): array
    {
        return array_filter([
            'admin.safeguarding.index'          => SafeguardingConcern::whereIn('status', ['new', 'acknowledged'])->count(),
            'admin.risks.index'                 => Risk::where('status', '!=', 'closed')->whereNotNull('review_due')->whereDate('review_due', '<', now())->count(),
            'admin.volunteers.index'            => VolunteerEngagement::where('status', 'applied')->count(),
            'admin.speaker-applications.index'  => SpeakerApplication::where('status', 'new')->count(),
            'admin.job-applications.index'      => JobApplication::where('status', 'new')->count(),
            'admin.briefs.index'                => \App\Models\PartnerBrief::where('status', 'new')->count(),
            'admin.referrals.index'             => \App\Models\Referral::where('status', 'new')->count(),
            'admin.sync.index'                  => \App\Models\EmailSyncFailure::unresolved()->count(),
        ]);
    }
}
