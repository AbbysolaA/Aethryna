@extends('layouts.aethryna')

@section('title', 'Funnels | Admin | Skills Co-op')
@section('meta_robots', 'noindex, nofollow')

@section('content')
@include('admin._nav')

<div class="gl-stage">
    <div class="gl-wrap">
        <header class="gl-head gl-reveal">
            <div>
                <span class="gl-eyebrow">Insights</span>
                <h1 class="gl-title">How far <em>people get</em></h1>
                <p class="gl-sub">{{ $funnels[$funnel][1] }} Filter by the channel that first brought each person. Only steps the site records are counted: no page visits, no attendance.</p>
            </div>
            <nav class="gl-chips" aria-label="Choose a funnel">
                @foreach ($funnels as $key => [$label])
                    <a href="{{ route('admin.insights.funnels', ['funnel' => $key]) }}" @class(['gl-chipbtn', 'is-on' => $funnel === $key]) @if ($funnel === $key) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </header>

        <nav class="gl-chips gl-reveal" style="--i:1; margin-bottom:18px" aria-label="Filter by channel">
            <a href="{{ route('admin.insights.funnels', ['funnel' => $funnel]) }}" @class(['gl-chipbtn', 'is-on' => ! $channel])>All channels <span class="gl-count">{{ $total }}</span></a>
            @foreach ($channels as $name => $count)
                <a href="{{ route('admin.insights.funnels', ['funnel' => $funnel, 'channel' => $name]) }}" @class(['gl-chipbtn', 'is-on' => $channel === $name])>{{ $name }} <span class="gl-count">{{ $count }}</span></a>
            @endforeach
        </nav>

        <section class="gl-card gl-reveal" style="--i:2" aria-labelledby="funnel-h">
            <div class="gl-card-head">
                <h2 id="funnel-h">{{ $funnels[$funnel][0] }}{{ $channel ? ': '.$channel : '' }}</h2>
                @if (! empty($steps) && $steps[0]['count'])
                    <span class="gl-small gl-muted">Percentages are of step 1</span>
                @endif
            </div>

            @if (empty($steps) || ! $steps[0]['count'])
                <div class="gl-empty">Nobody in this funnel yet.</div>
            @else
                <ol class="fn-steps">
                    @foreach ($steps as $step)
                        <li class="fn-step" style="--i:{{ $loop->index }}">
                            <div class="fn-label">
                                <span class="fn-num">{{ $loop->iteration }}</span>
                                <div>
                                    <strong>{{ $step['label'] }}</strong>
                                    <span class="gl-small gl-muted">{{ $step['hint'] }}</span>
                                </div>
                            </div>
                            <div class="fn-bar-wrap">
                                <div class="fn-bar"><span style="width:{{ max($step['pct'], $step['count'] ? 2 : 0) }}%"></span></div>
                            </div>
                            <div class="fn-figs">
                                <span class="fn-count">{{ number_format($step['count']) }}</span>
                                <span class="gl-small gl-muted">{{ $step['pct'] }}%@if ($step['fromPrev'] !== null) &middot; {{ $step['fromPrev'] }}% of previous @endif</span>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>
</div>

@push('styles')
<style>
    .fn-steps { list-style: none; margin: 0; padding: 0; display: grid; gap: 6px; }
    .fn-step {
        display: grid; grid-template-columns: minmax(220px, 1.1fr) minmax(0, 2fr) 150px; gap: 16px; align-items: center;
        padding: 12px 4px; border-top: 1px solid var(--gl-line);
        animation: gl-rise .6s var(--gl-ease) both; animation-delay: calc(var(--i) * 90ms + 150ms);
    }
    .fn-step:first-child { border-top: 0; }
    .fn-label { display: flex; gap: 12px; align-items: flex-start; }
    .fn-label strong { display: block; color: var(--gl-ink); }
    .fn-num { width: 26px; height: 26px; border-radius: 9px; display: grid; place-items: center; flex: none; background: rgba(3, 139, 137, 0.12); color: var(--gl-teal); font-weight: 700; font-size: 0.8rem; }
    .fn-bar { height: 30px; border-radius: 10px; background: rgba(5, 88, 96, 0.07); overflow: hidden; }
    .fn-bar span {
        display: block; height: 100%; border-radius: 10px;
        background: linear-gradient(90deg, var(--gl-deep), var(--gl-teal) 60%, #6fd3c3);
        transform-origin: left; animation: gl-grow 1.1s var(--gl-ease) both; animation-delay: calc(var(--i) * 90ms + 250ms);
    }
    .fn-figs { text-align: right; }
    .fn-count { display: block; font-family: 'Outfit', sans-serif; font-size: 1.4rem; font-weight: 600; color: var(--gl-ink); font-variant-numeric: tabular-nums; }
    @media (max-width: 760px) {
        .fn-step { grid-template-columns: 1fr auto; }
        .fn-bar-wrap { grid-column: 1 / -1; grid-row: 2; }
    }
    @media (prefers-reduced-motion: reduce) { .fn-step, .fn-bar span { animation: none; } }
</style>
@endpush
@endsection
