@extends('layouts.aethryna')

@section('title', 'Admin Dashboard | Skills Co-op')
@section('meta_robots', 'noindex, nofollow')

{{--
    The dashboard, arranged the way the reference dashboards are: the
    headline numbers across the top, one main visual (the month at a glance),
    and a helper column down the right with what needs doing. The assessment
    analytics the old dashboard led with sit underneath.
--}}
@php
    use App\Models\Assessment;
    use App\Models\Pathway;
    use App\Models\User;
    use App\Support\Insights\Kpis;

    $kpis = Kpis::all();
    $attention = \App\Support\Insights\Attention::items();
    $calendar = \App\Support\Insights\MonthCalendar::build(request()->query('month'));
    $nextSession = \App\Models\PanelSession::upcoming()->whereNotNull('event_date')->where('event_date', '>', now()->subHours(3))->with('speakers')->first();

    $firstName = trim(strtok((string) Auth::user()->name, ' ')) ?: 'there';
    $hour = (int) now()->timezone('Europe/London')->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

    // Assessment analytics, as the old dashboard had them. Learners only:
    // staff and volunteers are counted separately.
    $totalLearners = User::whereIn('role', ['user', 'learner'])->count();
    $staffAndVolunteers = User::whereNotIn('role', ['user', 'learner'])->count();
    $totalAssessments = Assessment::count();
    $completedAssessments = Assessment::where('status', 'completed')->count();
    $completionRate = $totalAssessments > 0 ? round($completedAssessments / $totalAssessments * 100, 1) : 0;
    $clusters = collect(['T' => 'Technical', 'C' => 'Creative', 'B' => 'Business', 'S' => 'Security', 'F' => 'Foundation'])
        ->map(fn ($name, $code) => ['name' => $name, 'count' => Assessment::where('status', 'completed')->where('scores->'.$code, '>', 2)->count()]);
    $clusterTotal = max(1, $clusters->sum('count'));
    $popularPathways = Pathway::withCount('assessmentResults')->orderByDesc('assessment_results_count')->take(5)->get();
    $recentAssessments = Assessment::with('user')->where('status', 'completed')->latest()->take(5)->get();
@endphp

@section('content')
@include('admin._nav')
@include('admin.panels._join-link-warning')

<div class="gl-stage">
    <div class="gl-wrap">
        @include('admin._glass-flash')

        <div class="dx">
            {{-- Main column --}}
            <div class="dx-main">
                <section class="gl-card gl-card--deep dx-hero gl-reveal" aria-labelledby="dx-hello">
                    <div>
                        <span class="gl-eyebrow">{{ now()->timezone('Europe/London')->format('l j F Y') }}</span>
                        <h1 id="dx-hello" class="gl-title" style="color:#fff">{{ $greeting }}, <em style="color:#9fe3d9">{{ $firstName }}</em></h1>
                        <p class="gl-sub">
                            {{ count($attention) ? count($attention).' '.(count($attention) === 1 ? 'thing' : 'things').' to do' : 'Nothing waiting on you' }}@if ($nextSession), and the next session is {{ $nextSession->event_date->isToday() ? 'today' : $nextSession->event_date->diffForHumans(['parts' => 1]) }}@endif.
                        </p>
                    </div>
                    @if ($nextSession)
                        <a href="{{ route('admin.panels.edit', $nextSession) }}" class="dx-next" aria-label="Next session: {{ $nextSession->tagline }}">
                            <span class="gl-eyebrow">Next session</span>
                            <strong>{{ $nextSession->tagline }}</strong>
                            <span>{{ $nextSession->event_date->format('D j M, g.ia') }} &middot; {{ $nextSession->confirmedCount() }} registered</span>
                            @if ($nextSession->speakers->isNotEmpty())
                                <span class="dx-faces">
                                    @foreach ($nextSession->speakers->take(5) as $speaker)
                                        <img src="{{ $speaker->photoUrl() }}" alt="" width="28" height="28" loading="lazy">
                                    @endforeach
                                </span>
                            @endif
                        </a>
                    @endif
                </section>

                <div class="gl-grid gl-grid-4">
                    @foreach ($kpis as $kpi)
                        @php($spark = Kpis::sparkPaths($kpi['series']))
                        <a href="{{ $kpi['url'] }}" class="gl-card dx-kpi gl-reveal" style="--i:{{ $loop->index + 1 }}">
                            <div class="gl-kpi-label"><span class="gl-kpi-icon"><i class="fas {{ $kpi['icon'] }}" aria-hidden="true"></i></span>{{ $kpi['label'] }}</div>
                            <div class="gl-kpi-value" data-gl-count="{{ $kpi['value'] }}">{{ number_format($kpi['value']) }}</div>
                            <div class="gl-kpi-foot">
                                <span class="gl-delta is-{{ $kpi['delta']['tone'] }}" title="{{ $kpi['recent'] }} in the last 30 days, {{ $kpi['previous'] }} in the 30 before">{{ $kpi['delta']['text'] }}</span>
                                <svg class="gl-spark" viewBox="0 0 96 30" role="img" aria-label="Weekly trend over the last {{ Kpis::WEEKS }} weeks">
                                    <path class="area" d="{{ $spark['area'] }}"/>
                                    <path class="line" d="{{ $spark['line'] }}"/>
                                </svg>
                            </div>
                        </a>
                    @endforeach
                </div>

                {{-- The main visual: the month at a glance. --}}
                <section class="gl-card dx-cal gl-reveal" style="--i:5" aria-labelledby="dx-cal-h">
                    <div class="dx-cal-head">
                        <div>
                            <span class="gl-eyebrow">Month at a glance</span>
                            <h2 id="dx-cal-h" class="dx-h2">{{ $calendar['month']->format('F') }} <em>{{ $calendar['month']->format('Y') }}</em></h2>
                        </div>
                        <div class="dx-cal-stats">
                            <span><strong>{{ $calendar['totals']['sessions'] }}</strong> {{ $calendar['totals']['sessions'] === 1 ? 'session' : 'sessions' }}</span>
                            <span><strong>{{ $calendar['totals']['registrations'] }}</strong> registered</span>
                            <span><strong>{{ $calendar['totals']['unlocks'] }}</strong> unlocks</span>
                            <span><strong>{{ $calendar['totals']['sends'] }}</strong> emails sent</span>
                        </div>
                        <nav class="dx-cal-nav" aria-label="Change month">
                            <a href="{{ route('admin.dashboard', ['month' => $calendar['prev']]) }}" class="gl-chipbtn" aria-label="Previous month"><i class="fas fa-chevron-left" aria-hidden="true"></i></a>
                            <a href="{{ route('admin.dashboard') }}" class="gl-chipbtn">Today</a>
                            <a href="{{ route('admin.dashboard', ['month' => $calendar['next']]) }}" class="gl-chipbtn" aria-label="Next month"><i class="fas fa-chevron-right" aria-hidden="true"></i></a>
                        </nav>
                    </div>

                    <div class="gl-scroll">
                        <table class="dx-grid">
                            <thead>
                                <tr>@foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d)<th scope="col">{{ $d }}</th>@endforeach</tr>
                            </thead>
                            <tbody>
                                @foreach ($calendar['weeks'] as $week)
                                    <tr>
                                        @foreach ($week as $day)
                                            <td @class(['dx-day', 'is-out' => ! $day['inMonth'], 'is-today' => $day['isToday']]) style="--heat:{{ $day['heat'] }}">
                                                <span class="dx-date">{{ $day['date']->day }}</span>
                                                @foreach ($day['sessions'] as $session)
                                                    <a href="{{ route('admin.panels.edit', $session) }}" class="dx-ev is-session" title="{{ $session->tagline }}"><i class="fas fa-microphone-lines" aria-hidden="true"></i> {{ \Illuminate\Support\Str::limit($session->tagline, 22) }}</a>
                                                @endforeach
                                                @foreach ($day['sends'] as $run)
                                                    <a href="{{ route('admin.campaigns.show', $run->campaign_key) }}" class="dx-ev is-send" title="{{ $run->title }}"><i class="fas fa-paper-plane" aria-hidden="true"></i> {{ $run->sent }} sent</a>
                                                @endforeach
                                                @if ($day['registrations'] || $day['unlocks'])
                                                    <span class="dx-counts">
                                                        @if ($day['registrations'])<span title="Registrations">+{{ $day['registrations'] }}</span>@endif
                                                        @if ($day['unlocks'])<span class="is-unlock" title="Prompt unlocks"><i class="fas fa-unlock-keyhole" aria-hidden="true"></i>{{ $day['unlocks'] }}</span>@endif
                                                    </span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="dx-legend gl-small gl-muted">
                        <span><i class="dx-key is-session"></i> Session</span>
                        <span><i class="dx-key is-send"></i> Campaign sent</span>
                        <span><i class="dx-key is-heat"></i> Darker days had more registrations</span>
                    </p>
                </section>

                {{-- Assessment analytics, from the old dashboard. --}}
                <section aria-labelledby="dx-assess-h">
                    <h2 id="dx-assess-h" class="gl-eyebrow dx-section-label">Assessment analytics</h2>
                    <div class="gl-grid gl-grid-4">
                        @foreach ([
                            ['Learners', $totalLearners, 'Plus '.$staffAndVolunteers.' staff and volunteers', 'fa-users'],
                            ['Assessments started', $totalAssessments, 'Includes ones not finished', 'fa-brain'],
                            ['Completion rate', $completionRate.'%', $completedAssessments.' completed', 'fa-circle-check'],
                            ['Assessment pathways', Pathway::count(), 'Outcomes the quiz maps onto', 'fa-route'],
                        ] as $i => [$label, $value, $hint, $icon])
                            <div class="gl-card gl-reveal" style="--i:{{ $i + 6 }}">
                                <div class="gl-kpi-label"><span class="gl-kpi-icon"><i class="fas {{ $icon }}" aria-hidden="true"></i></span>{{ $label }}</div>
                                <div class="gl-kpi-value">{{ is_numeric($value) ? number_format($value) : $value }}</div>
                                <p class="gl-small gl-muted" style="margin:6px 0 0">{{ $hint }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="gl-grid gl-grid-3 gl-section">
                        <div class="gl-card gl-reveal" style="--i:10">
                            <div class="gl-card-head"><h3>Pathway distribution</h3><a href="{{ route('admin.reports') }}" class="gl-small" style="color:var(--gl-deep); font-weight:700">Reports &rarr;</a></div>
                            @foreach ($clusters as $code => $c)
                                <div class="dx-bar-row">
                                    <span>{{ $c['name'] }}</span>
                                    <div class="gl-bar"><span style="width:{{ round($c['count'] / $clusterTotal * 100) }}%"></span></div>
                                    <strong>{{ $c['count'] }}</strong>
                                </div>
                            @endforeach
                        </div>
                        <div class="gl-card gl-reveal" style="--i:11">
                            <div class="gl-card-head"><h3>Popular pathways</h3></div>
                            <ol class="gl-list dx-ranked">
                                @foreach ($popularPathways as $pathway)
                                    <li><span class="dx-rank">{{ $loop->iteration }}</span><span style="flex:1">{{ $pathway->name }}</span><strong>{{ $pathway->assessment_results_count }}</strong></li>
                                @endforeach
                            </ol>
                        </div>
                        <div class="gl-card gl-reveal" style="--i:12">
                            <div class="gl-card-head"><h3>Recent assessments</h3><a href="{{ route('admin.assessments.index') }}" class="gl-small" style="color:var(--gl-deep); font-weight:700">All &rarr;</a></div>
                            @if ($recentAssessments->isEmpty())
                                <div class="gl-empty gl-small">No completed assessments yet.</div>
                            @else
                                <ul class="gl-list">
                                    @foreach ($recentAssessments as $a)
                                        <li><a href="{{ route('admin.assessments.show', $a) }}">{{ $a->contact_name ?: ($a->user?->name ?: 'Guest') }}</a><span class="gl-small gl-muted" style="margin-left:auto">{{ $a->created_at->format('j M') }}</span></li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                </section>
            </div>

            {{-- Helper column --}}
            <aside class="dx-side" aria-label="To do">
                <section class="gl-card gl-reveal" style="--i:2" aria-labelledby="dx-todo-h">
                    <div class="gl-card-head">
                        <h2 id="dx-todo-h" class="dx-h3">To do</h2>
                        <span @class(['gl-chip', 'is-plain', 'is-bad' => collect($attention)->contains('level', 'bad')])>{{ count($attention) }}</span>
                    </div>
                    @if (count($attention))
                        <ul class="dx-todo">
                            @foreach ($attention as $item)
                                <li class="is-{{ $item['level'] }}">
                                    <span class="dx-check" aria-hidden="true"></span>
                                    <div>
                                        <p>{{ $item['text'] }}</p>
                                        <a href="{{ $item['url'] }}">{{ $item['action'] }} &rarr;</a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="gl-empty"><i class="fas fa-mug-hot" aria-hidden="true"></i><br>All clear.</div>
                    @endif
                </section>

                <details class="gl-card dx-how gl-reveal" style="--i:3">
                    <summary><span class="gl-eyebrow">How this page works</span></summary>
                    <ul class="gl-small">
                        <li><strong>Numbers</strong> compare the last 30 days with the 30 before. The line is the last 12 weeks.</li>
                        <li><strong>The calendar</strong> shows sessions, campaign emails and daily sign-ups. Click a session or a send to open it.</li>
                        <li><strong>To do</strong> gathers what needs a person from across the admin, most urgent first.</li>
                        <li>Press <kbd>⌘K</kbd> or <kbd>Ctrl+K</kbd> anywhere to find anyone.</li>
                    </ul>
                </details>
            </aside>
        </div>
    </div>
</div>

@push('styles')
<style>
    .dx { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 20px; align-items: start; }
    .dx-main { display: grid; grid-template-columns: minmax(0, 1fr); gap: 18px; min-width: 0; }
    .dx-side { display: grid; gap: 18px; position: sticky; top: 84px; }
    .dx-hero { display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap; padding: 26px 28px; }
    .dx-hero .gl-sub { color: rgba(232, 245, 243, 0.85); }
    .dx-next {
        display: grid; gap: 3px; min-width: 240px; max-width: 320px; padding: 14px 16px; border-radius: 18px; text-decoration: none; color: #fff;
        background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.18); transition: background .2s;
    }
    .dx-next:hover { background: rgba(255, 255, 255, 0.16); }
    .dx-next strong { font-family: 'Outfit', sans-serif; font-weight: 600; font-size: 1.05rem; }
    .dx-next > span:not(.gl-eyebrow):not(.dx-faces) { font-size: 0.85rem; color: rgba(232, 245, 243, 0.8); }
    .dx-faces { display: flex; margin-top: 6px; }
    .dx-faces img { width: 28px; height: 28px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(5, 88, 96, 0.9); margin-left: -6px; }
    .dx-faces img:first-child { margin-left: 0; }
    .dx-kpi .gl-kpi-value { font-size: 2rem; }

    .dx-h2 { font-family: 'Outfit', sans-serif; font-size: 1.6rem; font-weight: 600; color: var(--gl-ink); margin: 2px 0 0; letter-spacing: -0.02em; }
    .dx-h2 em { font-family: Georgia, serif; font-weight: 400; color: var(--gl-teal); }
    .dx-h3 { font-size: 1.15rem !important; }
    .dx-cal-head { display: flex; align-items: flex-end; gap: 16px 24px; flex-wrap: wrap; margin-bottom: 14px; }
    .dx-cal-stats { display: flex; gap: 16px; flex-wrap: wrap; font-size: 0.85rem; color: var(--gl-muted); }
    .dx-cal-stats strong { font-family: 'Outfit', sans-serif; font-size: 1.15rem; color: var(--gl-ink); margin-right: 3px; }
    .dx-cal-nav { display: flex; gap: 6px; margin-left: auto; }
    .dx-cal-nav .gl-chipbtn { padding: 6px 12px; }
    .dx-grid { width: 100%; min-width: 640px; border-collapse: separate; border-spacing: 5px; table-layout: fixed; }
    .dx-grid th { font-family: 'IBM Plex Mono', monospace; font-size: 0.62rem; letter-spacing: 1.2px; text-transform: uppercase; color: var(--gl-muted); font-weight: 600; text-align: left; padding: 0 6px 2px; }
    .dx-day {
        height: 92px; vertical-align: top; padding: 7px; border-radius: 14px;
        background: rgba(3, 139, 137, calc(0.04 + var(--heat) * 0.22)); border: 1px solid rgba(255, 255, 255, 0.7);
    }
    .dx-day.is-out { opacity: .42; }
    .dx-day.is-today { box-shadow: inset 0 0 0 2px var(--gl-teal); background-color: rgba(255, 255, 255, 0.85); }
    .dx-date { display: block; font-weight: 700; font-size: 0.82rem; color: var(--gl-ink); margin-bottom: 4px; }
    .dx-day.is-today .dx-date { color: var(--gl-teal); }
    .dx-ev { display: block; font-size: 0.7rem; font-weight: 700; padding: 3px 6px; border-radius: 7px; margin-bottom: 3px; text-decoration: none; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .dx-ev.is-session { background: var(--gl-deep); color: #fff; }
    .dx-ev.is-send { background: rgba(238, 157, 29, 0.22); color: var(--gl-amber-ink); }
    .dx-counts { display: flex; gap: 6px; font-size: 0.7rem; font-weight: 700; color: var(--gl-deep); }
    .dx-counts .is-unlock { color: var(--gl-amber-ink); }
    .dx-counts i { font-size: 0.6rem; margin-right: 2px; }
    .dx-legend { display: flex; gap: 16px; flex-wrap: wrap; margin: 10px 4px 0; }
    .dx-legend span { display: inline-flex; align-items: center; gap: 6px; }
    .dx-key { width: 12px; height: 12px; border-radius: 4px; display: inline-block; }
    .dx-key.is-session { background: var(--gl-deep); }
    .dx-key.is-send { background: rgba(238, 157, 29, 0.5); }
    .dx-key.is-heat { background: linear-gradient(90deg, rgba(3, 139, 137, 0.06), rgba(3, 139, 137, 0.3)); }

    .dx-section-label { display: block; margin: 10px 4px 12px; }
    .dx-bar-row { display: grid; grid-template-columns: 90px 1fr 28px; align-items: center; gap: 10px; padding: 6px 0; font-size: 0.88rem; }
    .dx-bar-row strong { text-align: right; color: var(--gl-ink); }
    .dx-ranked li { gap: 10px; }
    .dx-rank { width: 24px; height: 24px; border-radius: 8px; display: grid; place-items: center; background: rgba(3, 139, 137, 0.12); color: var(--gl-teal); font-weight: 700; font-size: 0.75rem; flex: none; }

    .dx-todo { list-style: none; margin: 0; padding: 0; display: grid; gap: 4px; }
    .dx-todo li { display: flex; gap: 12px; padding: 10px 0; border-top: 1px solid var(--gl-line); }
    .dx-todo li:first-child { border-top: 0; padding-top: 0; }
    .dx-todo p { margin: 0 0 3px; font-size: 0.88rem; color: var(--gl-ink); line-height: 1.4; }
    .dx-todo a { font-size: 0.8rem; font-weight: 700; color: var(--gl-deep); text-decoration: none; }
    .dx-todo a:hover { text-decoration: underline; }
    .dx-check { width: 18px; height: 18px; border-radius: 6px; flex: none; margin-top: 1px; border: 2px solid var(--gl-teal); }
    .dx-todo li.is-bad .dx-check { border-color: var(--gl-red); background: rgba(180, 35, 44, 0.1); }
    .dx-todo li.is-warn .dx-check { border-color: var(--gl-amber); background: rgba(238, 157, 29, 0.14); }
    .dx-how summary { cursor: pointer; list-style: none; }
    .dx-how summary::-webkit-details-marker { display: none; }
    .dx-how summary .gl-eyebrow::before { content: '\25B8  '; }
    .dx-how[open] summary .gl-eyebrow::before { content: '\25BE  '; }
    .dx-how ul { margin: 12px 0 0; padding-left: 18px; display: grid; gap: 8px; color: var(--gl-text); }
    .dx-how kbd { font-family: 'IBM Plex Mono', monospace; font-size: 0.7rem; padding: 1px 5px; border-radius: 5px; background: rgba(5, 88, 96, 0.08); }

    /* One column: greeting first, then what to do, then everything else. */
    @media (max-width: 1180px) {
        .dx { grid-template-columns: minmax(0, 1fr); gap: 18px; }
        .dx-main { display: contents; }
        .dx-main > * { order: 2; min-width: 0; }
        .dx-main > .dx-hero { order: 0; }
        .dx-side { position: static; order: 1; }
    }
    @media (max-width: 640px) {
        .dx-hero { padding: 22px; }
        .dx-next { min-width: 0; max-width: none; width: 100%; }
        .dx-cal-nav { margin-left: 0; }
    }
</style>
@endpush
@endsection
