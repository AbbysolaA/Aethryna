{{--
    The top of the dashboard: a greeting, the headline numbers with their
    trend, everything that needs attention, the next session, and the way
    into every section. On the glass stage.
--}}
@php
    $kpis = \App\Support\Insights\Kpis::all();
    $attention = \App\Support\Insights\Attention::items();
    $nextSession = \App\Models\PanelSession::upcoming()->whereNotNull('event_date')->where('event_date', '>', now()->subHours(3))->with('speakers')->first();
    $firstName = trim(strtok((string) Auth::user()->name, ' ')) ?: 'there';
    $hour = (int) now()->timezone('Europe/London')->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

    $openConcerns = \App\Models\SafeguardingConcern::whereIn('status', ['new', 'acknowledged'])->count();
    $overdueRisks = \App\Models\Risk::where('status', '!=', 'closed')->whereNotNull('review_due')->whereDate('review_due', '<', now())->count();
    $openApplications = \App\Models\VolunteerEngagement::where('status', 'applied')->count();

    $shortcuts = [
        ['admin.campaigns.index', 'Campaigns', 'fa-paper-plane', null],
        ['admin.panels.index', 'Panels', 'fa-microphone-lines', null],
        ['admin.speakers.tracker', 'Speaker tracker', 'fa-list-check', null],
        ['admin.registrations.index', 'Registrations', 'fa-clipboard-list', null],
        ['admin.insights.audience', 'Audience retention', 'fa-table-cells', null],
        ['admin.insights.funnels', 'Funnels', 'fa-filter', null],
        ['admin.safeguarding.index', 'Safeguarding', 'fa-shield-halved', $openConcerns],
        ['admin.risks.index', 'Risk register', 'fa-clipboard-check', $overdueRisks],
        ['admin.volunteers.index', 'Volunteers', 'fa-hands-helping', $openApplications],
        ['admin.volunteer-roles.index', 'Positions', 'fa-briefcase', null],
        ['admin.posts.index', 'Blog posts', 'fa-pen-nib', null],
        ['admin.volunteer-documents.index', 'Onboarding pack', 'fa-folder-open', null],
        ['admin.staff.index', 'Staff & access', 'fa-user-shield', null],
        ['admin.users', 'Users', 'fa-users', null],
        ['admin.reports', 'Reports', 'fa-chart-bar', null],
        ['admin.content', 'Questions & pathways', 'fa-sliders', null],
    ];
@endphp

<div class="gl-stage">
    <div class="gl-wrap">
        @include('admin._glass-flash')

        <div class="db-hero gl-card gl-card--deep gl-reveal">
            <div>
                <span class="gl-eyebrow">{{ now()->timezone('Europe/London')->format('l j F Y') }}</span>
                <h1 class="gl-title" style="color:#fff">{{ $greeting }}, <em style="color:#9fe3d9">{{ $firstName }}</em></h1>
                <p class="gl-sub">
                    @if (count($attention))
                        {{ count($attention) }} {{ count($attention) === 1 ? 'thing needs' : 'things need' }} your attention today.
                    @else
                        Nothing needs your attention right now.
                    @endif
                    @if ($nextSession)
                        The next session is {{ $nextSession->event_date->isToday() ? 'today' : $nextSession->event_date->diffForHumans(['parts' => 1, 'syntax' => \Carbon\CarbonInterface::DIFF_RELATIVE_TO_NOW]) }}.
                    @endif
                </p>
            </div>
            <button type="button" class="gl-btn gl-btn--ghost db-search" data-cmdk-open>
                <i class="fas fa-magnifying-glass" aria-hidden="true"></i> Find anyone <kbd>⌘K</kbd>
            </button>
        </div>

        <div class="gl-grid gl-grid-4 gl-section">
            @foreach ($kpis as $kpi)
                @php($spark = \App\Support\Insights\Kpis::sparkPaths($kpi['series']))
                <a href="{{ $kpi['url'] }}" class="gl-card gl-reveal" style="--i:{{ $loop->index + 1 }}">
                    <div class="gl-kpi-label"><span class="gl-kpi-icon"><i class="fas {{ $kpi['icon'] }}" aria-hidden="true"></i></span>{{ $kpi['label'] }}</div>
                    <div class="gl-kpi-value" data-gl-count="{{ $kpi['value'] }}">{{ number_format($kpi['value']) }}</div>
                    <div class="gl-kpi-foot">
                        <span class="gl-delta is-{{ $kpi['delta']['tone'] }}" title="{{ $kpi['recent'] }} in the last 30 days, {{ $kpi['previous'] }} in the 30 before">{{ $kpi['delta']['text'] }} <span class="gl-muted" style="font-weight:500">30d</span></span>
                        <svg class="gl-spark" viewBox="0 0 96 30" role="img" aria-label="Weekly trend over the last {{ \App\Support\Insights\Kpis::WEEKS }} weeks">
                            <path class="area" d="{{ $spark['area'] }}"/>
                            <path class="line" d="{{ $spark['line'] }}"/>
                        </svg>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="db-main gl-section">
            <section class="gl-card gl-reveal" style="--i:5" aria-labelledby="attention-h">
                <div class="gl-card-head">
                    <h2 id="attention-h">Needs attention</h2>
                    <span @class(['gl-chip', 'is-plain', 'is-bad' => collect($attention)->contains('level', 'bad')])>{{ count($attention) }}</span>
                </div>
                @if (count($attention))
                    <ul class="gl-list db-attention">
                        @foreach ($attention as $item)
                            <li>
                                <span class="gl-dot is-{{ $item['level'] }}" aria-hidden="true"></span>
                                <span class="db-attn-text">{{ $item['text'] }}</span>
                                <a href="{{ $item['url'] }}" class="gl-btn gl-btn--ghost db-attn-btn">{{ $item['action'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="gl-empty"><i class="fas fa-mug-hot" aria-hidden="true"></i><br>All clear.</div>
                @endif
            </section>

            <section class="gl-card gl-reveal" style="--i:6" aria-labelledby="next-h">
                <div class="gl-card-head"><h2 id="next-h">Next session</h2></div>
                @if ($nextSession)
                    @php($confirmed = $nextSession->confirmedCount())
                    <span class="gl-eyebrow">{{ $nextSession->event_date->format('D j M, g.ia') }}</span>
                    <h3 style="font-size:1.25rem; margin:4px 0 12px">{{ $nextSession->tagline }}</h3>

                    <div class="db-next-stats">
                        <div>
                            <div class="gl-kpi-value" data-gl-count="{{ $confirmed }}">{{ $confirmed }}</div>
                            <div class="gl-small gl-muted">registered{{ $nextSession->capacity ? ' of '.$nextSession->capacity : '' }}</div>
                        </div>
                        <div>
                            @php($days = (int) max(0, now()->startOfDay()->diffInDays($nextSession->event_date->copy()->startOfDay())))
                            <div class="gl-kpi-value">{{ $days }}</div>
                            <div class="gl-small gl-muted">{{ $days === 1 ? 'day' : 'days' }} to go</div>
                        </div>
                    </div>

                    @if ($nextSession->capacity)
                        <div class="gl-bar" style="margin:12px 0 4px"><span style="width:{{ min(100, round($confirmed / max(1, $nextSession->capacity) * 100)) }}%"></span></div>
                    @endif

                    <div class="gl-chips" style="margin-top:12px">
                        @if ($nextSession->isInPerson())
                            <span class="gl-chip is-info">In person</span>
                        @elseif ($nextSession->join_url)
                            <span class="gl-chip is-ok">Join link set</span>
                        @else
                            <span class="gl-chip is-bad">No join link</span>
                        @endif
                        <span class="gl-chip is-plain">{{ $nextSession->speakers->count() }} {{ $nextSession->speakers->count() === 1 ? 'speaker' : 'speakers' }}</span>
                    </div>

                    @if ($nextSession->speakers->isNotEmpty())
                        <div class="db-faces" aria-label="Speakers">
                            @foreach ($nextSession->speakers->take(6) as $speaker)
                                <img src="{{ $speaker->photoUrl() }}" alt="{{ $speaker->name }}" title="{{ $speaker->name }}" loading="lazy" width="36" height="36">
                            @endforeach
                        </div>
                    @endif

                    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:16px">
                        <a href="{{ route('admin.panels.edit', $nextSession) }}" class="gl-btn gl-btn--deep">Open session</a>
                        <a href="{{ route('admin.speakers.tracker') }}" class="gl-btn gl-btn--ghost">Speaker tracker</a>
                    </div>
                @else
                    <div class="gl-empty">No session scheduled.<br><a href="{{ route('admin.panels.create') }}">Add one</a></div>
                @endif
            </section>
        </div>

        <section class="gl-section gl-reveal" style="--i:7" aria-labelledby="shortcuts-h">
            <h2 id="shortcuts-h" class="gl-eyebrow" style="display:block; margin:8px 4px 12px">Everything else</h2>
            <div class="db-shortcuts">
                @foreach ($shortcuts as [$route, $label, $icon, $badge])
                    <a href="{{ route($route) }}" class="gl-card db-shortcut">
                        <span class="gl-kpi-icon"><i class="fas {{ $icon }}" aria-hidden="true"></i></span>
                        <span>{{ $label }}</span>
                        @if ($badge)
                            <span class="gl-chip is-bad is-plain db-badge">{{ $badge }}</span>
                        @endif
                    </a>
                @endforeach
                <a href="{{ route('assessment.index') }}" target="_blank" rel="noopener" class="gl-card db-shortcut">
                    <span class="gl-kpi-icon"><i class="fas fa-play" aria-hidden="true"></i></span>
                    <span>Try the assessment</span>
                </a>
            </div>
        </section>

        <h2 class="gl-eyebrow" style="display:block; margin:34px 4px 0">Assessment analytics</h2>
    </div>
</div>

@push('styles')
<style>
    .db-hero { display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap; padding: 30px; }
    .db-hero .gl-sub { color: rgba(232, 245, 243, 0.85); }
    .db-search { color: #fff; background: rgba(255, 255, 255, 0.12); border-color: rgba(255, 255, 255, 0.25); }
    .db-search:hover { background: rgba(255, 255, 255, 0.2); }
    .db-search kbd { font-family: 'IBM Plex Mono', monospace; font-size: 0.72rem; padding: 2px 6px; border-radius: 6px; background: rgba(255, 255, 255, 0.16); }
    .db-main { display: grid; grid-template-columns: minmax(0, 1.7fr) minmax(0, 1fr); gap: 18px; align-items: start; }
    .db-attention li { align-items: flex-start; }
    .db-attention .gl-dot { margin-top: 6px; }
    .db-attn-text { flex: 1; }
    .db-attn-btn { padding: 5px 12px; font-size: 0.8rem; }
    .db-next-stats { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .db-next-stats .gl-kpi-value { margin-top: 0; }
    .db-faces { display: flex; margin-top: 14px; }
    .db-faces img { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; border: 2px solid #fff; margin-left: -8px; box-shadow: 0 4px 10px rgba(5, 88, 96, 0.15); }
    .db-faces img:first-child { margin-left: 0; }
    .db-shortcuts { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 12px; }
    .db-shortcut { display: flex; align-items: center; gap: 10px; padding: 14px; border-radius: 16px; font-weight: 700; color: var(--gl-deep); }
    .db-badge { margin-left: auto; }
    @media (max-width: 900px) { .db-main { grid-template-columns: minmax(0, 1fr); } }
</style>
@endpush
