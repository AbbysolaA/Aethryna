<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\BroadcastSend;
use App\Models\JobApplication;
use App\Models\PanelRecapSend;
use App\Models\PanelSession;
use App\Models\PanelSpeaker;
use App\Models\PromptUnlock;
use App\Models\SessionRegistration;
use App\Models\SpeakerApplication;
use App\Models\User;
use App\Models\VolunteerEngagement;
use App\Support\Insights\Funnels;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * ⌘K search, and the one page that shows everything about a person.
 *
 * A person is an email address: the same address across a registration,
 * a prompt unlock, an account and an application is one person, which is
 * the only join the site's tables share.
 */
class PersonSearchController extends Controller
{
    /** Where people turn up, as [model, name column, email column, label]. */
    private const SOURCES = [
        [SessionRegistration::class, 'name', 'email', 'registered'],
        [PromptUnlock::class, 'name', 'email', 'prompts'],
        [User::class, 'name', 'email', 'account'],
        [SpeakerApplication::class, 'name', 'email', 'pitched'],
        [JobApplication::class, 'name', 'email', 'applied'],
        [VolunteerEngagement::class, 'offer_name', 'offer_email', 'volunteer'],
        [Assessment::class, 'contact_name', 'contact_email', 'assessment'],
        [\App\Models\PartnerBrief::class, 'contact_name', 'email', 'brief'],
        [\App\Models\Referral::class, 'referrer_name', 'referrer_email', 'made a referral'],
        [\App\Models\Referral::class, 'referred_first_name', 'referred_contact', 'referred'],
    ];

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $groups = mb_strlen($q) >= 2 ? $this->results($q) : [];

        if ($request->wantsJson()) {
            return response()->json(['query' => $q, 'groups' => $groups]);
        }

        return view('admin.search', ['q' => $q, 'groups' => $groups]);
    }

    public function person(string $email)
    {
        $email = strtolower(urldecode($email));
        $match = fn ($query, string $column = 'email') => $query->whereRaw('lower('.$column.') = ?', [$email]);

        $registrations = $match(SessionRegistration::with('panelSession'))->orderByDesc('created_at')->get();
        $unlocks = $match(PromptUnlock::query())->orderByDesc('created_at')->get();
        $user = $match(User::query())->first();
        $pitches = $match(SpeakerApplication::query())->orderByDesc('created_at')->get();
        $jobs = $match(JobApplication::query())->orderByDesc('created_at')->get();
        $volunteering = $match(VolunteerEngagement::query(), 'offer_email')->orderByDesc('created_at')->get();
        $assessments = $match(Assessment::query(), 'contact_email')
            ->when($user, fn ($q) => $q->orWhere('user_id', $user->id))
            ->orderByDesc('created_at')->get();

        $briefs = $match(\App\Models\PartnerBrief::query())->orderByDesc('created_at')->get();
        $referrals = \App\Models\Referral::whereRaw('lower(referrer_email) = ?', [$email])
            ->orWhereRaw('lower(referred_contact) = ?', [$email])->orderByDesc('created_at')->get();

        $recaps = PanelRecapSend::whereRaw('lower(email) = ?', [$email])->get();
        $broadcasts = BroadcastSend::whereRaw('lower(email) = ?', [$email])->get();
        $panelNames = PanelSession::whereIn('id', $recaps->pluck('panel_session_id'))->pluck('tagline', 'id');

        $emails = $recaps->map(fn ($r) => ['what' => 'Recap: '.($panelNames[$r->panel_session_id] ?? 'a session'), 'when' => $r->created_at])
            ->merge($broadcasts->map(fn ($b) => ['what' => 'Prompts email ('.str_replace(['prompts:', '+'], ['', ', '], $b->broadcast).')', 'when' => $b->created_at]))
            ->merge($registrations->whereNotNull('speaker_invite_sent_at')->take(1)->map(fn ($r) => ['what' => 'Speaker pitch invite', 'when' => $r->speaker_invite_sent_at]))
            ->sortByDesc('when')->values();

        $found = $registrations->count() + $unlocks->count() + ($user ? 1 : 0) + $pitches->count()
            + $jobs->count() + $volunteering->count() + $assessments->count() + $briefs->count() + $referrals->count();

        abort_if($found === 0, 404);

        $name = collect([$user?->name, $registrations->first()?->name, $unlocks->first()?->name, $pitches->first()?->name,
            $jobs->first()?->name, $volunteering->first()?->offer_name, $assessments->first()?->contact_name,
            $briefs->first()?->contact_name,
            $referrals->first(fn ($r) => strtolower((string) $r->referrer_email) === $email)?->referrer_name,
            $referrals->first(fn ($r) => strtolower((string) $r->referred_contact) === $email)?->referred_first_name])->filter()->first();

        return view('admin.people.show', compact(
            'email', 'name', 'registrations', 'unlocks', 'user', 'pitches', 'jobs', 'volunteering', 'assessments', 'emails', 'briefs', 'referrals'
        ) + [
            'channel' => $registrations->isNotEmpty() ? Funnels::registrationChannel($registrations->last()) : ($unlocks->last()?->sourceLabel()),
            'since'   => collect([$registrations->min('created_at'), $unlocks->min('created_at'), $user?->created_at])->filter()->min(),
        ]);
    }

    private function results(string $q): array
    {
        $like = '%'.addcslashes(mb_strtolower($q), '%_\\').'%';
        // Every word must match the name or the address, so "rae smith"
        // and "smith rae" both find Rae Smith.
        $tokens = collect(preg_split('/\s+/', mb_strtolower($q)))->filter()
            ->map(fn ($t) => '%'.addcslashes($t, '%_\\').'%')->values();

        // People, merged across every table by address.
        $people = collect();
        foreach (self::SOURCES as [$model, $nameCol, $emailCol, $label]) {
            $model::query()
                ->where(function ($w) use ($tokens, $emailCol, $nameCol) {
                    foreach ($tokens as $token) {
                        $w->where(fn ($t) => $t->whereRaw('lower('.$emailCol.') like ?', [$token])->orWhereRaw('lower('.$nameCol.') like ?', [$token]));
                    }
                })
                ->whereNotNull($emailCol)
                ->limit(25)
                ->get([$nameCol, $emailCol])
                ->each(function ($row) use ($people, $nameCol, $emailCol, $label) {
                    $email = strtolower($row->{$emailCol});
                    // A referred person's contact can be a phone number.
                    if (! str_contains($email, '@')) {
                        return;
                    }
                    $entry = $people->get($email, ['name' => null, 'tags' => []]);
                    $entry['name'] ??= $row->{$nameCol};
                    $entry['tags'][$label] = true;
                    $people->put($email, $entry);
                });
        }

        $groups = [];

        if ($people->isNotEmpty()) {
            $groups[] = ['label' => 'People', 'items' => $people->take(8)->map(fn ($p, $email) => [
                'title' => $p['name'] ?: $email,
                'sub'   => $email.' · '.implode(', ', array_keys($p['tags'])),
                'url'   => route('admin.people.show', rawurlencode($email)),
                'icon'  => 'fa-user',
            ])->values()->all()];
        }

        $panels = PanelSession::where(fn ($w) => $w->whereRaw('lower(title) like ?', [$like])->orWhereRaw('lower(tagline) like ?', [$like])->orWhereRaw('lower(slug) like ?', [$like]))
            ->orderByDesc('event_date')->limit(5)->get();
        if ($panels->isNotEmpty()) {
            $groups[] = ['label' => 'Sessions', 'items' => $panels->map(fn ($p) => [
                'title' => $p->tagline ?: $p->title,
                'sub'   => $p->event_date?->format('j M Y'),
                'url'   => route('admin.panels.edit', $p),
                'icon'  => 'fa-microphone-lines',
            ])->all()];
        }

        $speakers = PanelSpeaker::whereRaw('lower(name) like ?', [$like])->limit(5)->get();
        if ($speakers->isNotEmpty()) {
            $groups[] = ['label' => 'Speakers', 'items' => $speakers->map(fn ($s) => [
                'title' => $s->name,
                'sub'   => $s->roleLine(),
                'url'   => route('admin.speakers.edit', $s),
                'icon'  => 'fa-user-tie',
            ])->all()];
        }

        return $groups;
    }
}
