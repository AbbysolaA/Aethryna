@extends('layouts.aethryna')

@section('title', 'Speaker tracker | Admin | Skills Co-op')
@section('meta_robots', 'noindex, nofollow')

@section('content')
@include('admin._nav')

<div class="gl-stage">
    <div class="gl-wrap">
        <header class="gl-head gl-reveal">
            <div>
                <span class="gl-eyebrow">Sessions</span>
                <h1 class="gl-title">Speaker <em>tracker</em></h1>
                <p class="gl-sub">What each speaker on an upcoming or recent session still needs: headshot, bio, LinkedIn for tagging on socials, their topic, and their prompts where the session publishes them.</p>
            </div>
            <nav class="gl-chips" aria-label="Filter speakers">
                @foreach (['all' => 'Everyone', 'missing' => 'Missing something', 'ready' => 'All set'] as $key => $label)
                    <a href="{{ route('admin.speakers.tracker', $key === 'all' ? [] : ['show' => $key]) }}" @class(['gl-chipbtn', 'is-on' => $filter === $key]) @if ($filter === $key) aria-current="true" @endif>
                        {{ $label }} <span class="gl-count">{{ $counts[$key] }}</span>
                    </a>
                @endforeach
            </nav>
        </header>

        @forelse ($groups as $group)
            @php($panel = $group['panel'])
            <section class="gl-section" aria-labelledby="panel-{{ $panel->id }}">
                <div class="st-panel-head gl-reveal">
                    <h2 id="panel-{{ $panel->id }}">{{ $panel->tagline }}</h2>
                    <span class="gl-chip {{ $panel->hasHappened() ? '' : 'is-info' }}">{{ $panel->hasHappened() ? 'Happened' : 'Upcoming' }} &middot; {{ $panel->event_date?->format('j M Y') }}</span>
                    <a href="{{ route('admin.panels.edit', $panel) }}" class="gl-small" style="margin-left:auto; color:var(--gl-deep); font-weight:700">Open session &rarr;</a>
                </div>
                <div class="gl-grid gl-grid-3">
                    @foreach ($group['rows'] as $row)
                        @php($s = $row['speaker'])
                        @php($circ = 2 * M_PI * 22)
                        <a href="{{ route('admin.speakers.edit', $s) }}" class="gl-card st-card gl-reveal" style="--i:{{ $loop->index + 1 }}">
                            <div class="st-top">
                                <img src="{{ $s->photoUrl() }}" alt="" width="56" height="56" loading="lazy">
                                <div class="st-name">
                                    <h3>{{ $s->name }}</h3>
                                    <p class="gl-small gl-muted">{{ \Illuminate\Support\Str::limit($s->roleLine(), 70) }}</p>
                                </div>
                                <svg class="st-ring" viewBox="0 0 52 52" role="img" aria-label="{{ $row['done'] }} of {{ $row['total'] }} done">
                                    <circle cx="26" cy="26" r="22" class="st-ring-bg"/>
                                    <circle cx="26" cy="26" r="22" @class(['st-ring-fg', 'is-done' => $row['done'] === $row['total']])
                                            stroke-dasharray="{{ round($circ, 2) }}" stroke-dashoffset="{{ round($circ * (1 - $row['percent'] / 100), 2) }}"/>
                                    <text x="26" y="30" text-anchor="middle">{{ $row['percent'] }}%</text>
                                </svg>
                            </div>
                            @if ($s->pivot->topic)
                                <p class="gl-small st-topic">{{ \Illuminate\Support\Str::limit($s->pivot->topic, 90) }}</p>
                            @endif
                            <div class="gl-chips">
                                @foreach ($row['checks'] as [$label, $ok])
                                    <span class="gl-chip {{ $ok ? 'is-ok' : 'is-warn' }}">{{ $ok ? $label : 'No '.lcfirst($label) }}</span>
                                @endforeach
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="gl-card gl-empty">No speakers on upcoming or recent sessions{{ $filter !== 'all' ? ' match that filter' : '' }}.</div>
        @endforelse
    </div>
</div>

@push('styles')
<style>
    .st-panel-head { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin: 8px 4px 14px; }
    .st-panel-head h2 { font-family: 'Outfit', system-ui, sans-serif; font-size: 1.25rem; font-weight: 600; color: var(--gl-ink); margin: 0; }
    .st-card { display: flex; flex-direction: column; gap: 12px; }
    .st-top { display: flex; align-items: center; gap: 12px; }
    .st-top img { width: 56px; height: 56px; border-radius: 18px; object-fit: cover; flex: none; box-shadow: 0 8px 18px -8px rgba(5, 88, 96, 0.5); }
    .st-name { flex: 1; min-width: 0; }
    .st-name p { margin: 2px 0 0; }
    .st-ring { width: 52px; height: 52px; flex: none; transform: rotate(-90deg); }
    .st-ring text { transform: rotate(90deg); transform-origin: 26px 26px; font: 700 11px 'Karla', sans-serif; fill: var(--gl-ink); }
    .st-ring-bg { fill: none; stroke: rgba(5, 88, 96, 0.1); stroke-width: 5; }
    .st-ring-fg { fill: none; stroke: var(--gl-amber); stroke-width: 5; stroke-linecap: round; transition: stroke-dashoffset 1s var(--gl-ease); }
    .st-ring-fg.is-done { stroke: var(--gl-teal); }
    .st-topic { margin: 0; color: var(--gl-text); }
</style>
@endpush
@endsection
