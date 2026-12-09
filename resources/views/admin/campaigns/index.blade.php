@extends('layouts.aethryna')

@section('title', 'Campaigns | Admin | Skills Co-op')
@section('meta_robots', 'noindex, nofollow')

@section('content')
@include('admin._nav')

<div class="gl-stage">
    <div class="gl-wrap">
        @include('admin._glass-flash')

        <header class="gl-head gl-reveal">
            <div>
                <span class="gl-eyebrow">Sessions</span>
                <h1 class="gl-title">Campaigns, <em>without the terminal</em></h1>
                <p class="gl-sub">Every email that goes to the whole bank: the recaps, the prompts announcements and the speaker invites. Open one to preview it, send yourself a test, then send it. Nobody ever gets the same one twice.</p>
            </div>
        </header>

        <div class="gl-grid gl-grid-3">
            <div class="gl-card gl-card--deep gl-reveal" style="--i:1">
                <div class="gl-kpi-label"><span class="gl-eyebrow">Emails sent so far</span></div>
                <div class="gl-kpi-value" data-gl-count="{{ $totals['emails'] }}">{{ number_format($totals['emails']) }}</div>
                <p class="gl-small gl-muted" style="margin:6px 0 0">Across every campaign, from here and from the command line.</p>
            </div>
            <div class="gl-card gl-reveal" style="--i:2">
                <div class="gl-kpi-label"><span class="gl-kpi-icon"><i class="fas fa-paper-plane" aria-hidden="true"></i></span> Emails waiting to go</div>
                <div class="gl-kpi-value" data-gl-count="{{ $totals['waiting'] }}">{{ number_format($totals['waiting']) }}</div>
                <p class="gl-small gl-muted" style="margin:6px 0 0">Across every ready campaign. One person can be waiting for several.</p>
            </div>
            <div class="gl-card gl-reveal" style="--i:3">
                <div class="gl-kpi-label"><span class="gl-kpi-icon"><i class="fas fa-satellite-dish" aria-hidden="true"></i></span> Sending now</div>
                <div class="gl-kpi-value">{{ $totals['sending'] }}</div>
                <p class="gl-small gl-muted" style="margin:6px 0 0">{{ $totals['sending'] ? 'Going out a batch a minute.' : 'Nothing is going out right now.' }}</p>
            </div>
        </div>

        <div class="cp-board gl-section">
            @foreach ($columns as $stage => [$label, $hint])
                <section class="cp-col gl-reveal" style="--i:{{ $loop->index + 4 }}" aria-labelledby="col-{{ $stage }}">
                    <header class="cp-col-head">
                        <h2 id="col-{{ $stage }}">{{ $label }}</h2>
                        <span class="gl-chip is-plain">{{ $board[$stage]->count() }}</span>
                    </header>
                    <p class="gl-small gl-muted cp-col-hint">{{ $hint }}</p>

                    @forelse ($board[$stage] as $campaign)
                        <a href="{{ route('admin.campaigns.show', $campaign->key()) }}" class="gl-card cp-item">
                            <div class="gl-chips">
                                <span @class(['gl-chip', 'is-info' => $campaign->kind() === 'Recap', 'is-warn' => $campaign->kind() === 'Prompts', 'is-ok' => in_array($campaign->kind(), ['Speaker invite', 'Cohort invite'])])>{{ $campaign->kind() }}</span>
                            </div>
                            <h3>{{ $campaign->title() }}</h3>

                            @if ($stage === 'sending' && ($run = $campaign->activeRun()))
                                <div class="gl-bar" style="margin-top:10px" role="progressbar" aria-valuenow="{{ $run->progress() }}" aria-valuemin="0" aria-valuemax="100"><span style="width:{{ $run->progress() }}%"></span></div>
                                <p class="gl-small gl-muted cp-meta"><span class="gl-pulse">&#9679;</span> {{ $run->sent }} of {{ $run->total }} sent</p>
                            @elseif ($stage === 'draft')
                                <p class="gl-small cp-meta cp-blocker">{{ $campaign->blocker() ?? 'Nobody in the bank to send to yet.' }}</p>
                            @elseif ($stage === 'ready')
                                <p class="gl-small cp-meta"><strong>{{ $campaign->pendingCount() }}</strong> to send
                                    @if ($campaign->sentCount())
                                        <span class="gl-muted">&middot; {{ $campaign->sentCount() }} already had it</span>
                                    @endif
                                </p>
                            @else
                                @php($r = $campaign->responses())
                                <p class="gl-small cp-meta"><strong>{{ $campaign->sentCount() }}</strong> sent
                                    @if ($r['unlocked'] + $r['registered'] + $r['pitched'] > 0)
                                        <span class="gl-muted">&middot; {{ $r['unlocked'] + $r['registered'] + $r['pitched'] }} acted on it</span>
                                    @endif
                                </p>
                            @endif
                        </a>
                    @empty
                        <p class="gl-empty gl-small">Nothing here.</p>
                    @endforelse
                </section>
            @endforeach
        </div>
    </div>
</div>

@push('styles')
<style>
    .cp-board { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; align-items: start; }
    .cp-col {
        background: rgba(255, 255, 255, 0.32); border: 1px solid rgba(255, 255, 255, 0.6);
        border-radius: 24px; padding: 14px; min-height: 200px;
    }
    .cp-col-head { display: flex; align-items: center; justify-content: space-between; padding: 4px 6px 0; }
    .cp-col-head h2 { font-family: 'Outfit', system-ui, sans-serif; font-size: 1rem; font-weight: 600; color: var(--gl-ink); margin: 0; }
    .cp-col-hint { margin: 4px 6px 12px; }
    .cp-item { display: block; padding: 16px; margin-bottom: 12px; border-radius: 18px; }
    .cp-item h3 { font-size: 0.98rem; margin-top: 10px; line-height: 1.3; }
    .cp-meta { margin: 8px 0 0; }
    .cp-blocker { color: var(--gl-amber-ink); }
    @media (max-width: 1080px) { .cp-board { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 640px) { .cp-board { grid-template-columns: minmax(0, 1fr); } }
</style>
@endpush
@endsection
