@extends('layouts.aethryna')

@section('title', 'Audience retention | Admin | Skills Co-op')
@section('meta_robots', 'noindex, nofollow')

@section('content')
@include('admin._nav')

<div class="gl-stage">
    <div class="gl-wrap">
        <header class="gl-head gl-reveal">
            <div>
                <span class="gl-eyebrow">Insights</span>
                <h1 class="gl-title">Does the audience <em>come back?</em></h1>
                <p class="gl-sub">Each row is everyone whose first session was that one. Each column after it is the share of them who registered for a later session too. This counts registrations, not attendance: the site has no record of who joined a call.</p>
            </div>
        </header>

        <div class="gl-grid gl-grid-4">
            <div class="gl-card gl-card--deep gl-reveal" style="--i:1">
                <span class="gl-eyebrow">Came back</span>
                <div class="gl-kpi-value" data-gl-count="{{ $rate }}" data-gl-suffix="%">{{ $rate }}%</div>
                <p class="gl-small gl-muted" style="margin:6px 0 0">{{ $returners }} of {{ $people }} registered for more than one session.</p>
            </div>
            <div class="gl-card gl-reveal" style="--i:2">
                <div class="gl-kpi-label"><span class="gl-kpi-icon"><i class="fas fa-user-group" aria-hidden="true"></i></span> People who registered</div>
                <div class="gl-kpi-value" data-gl-count="{{ $people }}">{{ $people }}</div>
            </div>
            <div class="gl-card gl-reveal" style="--i:3">
                <div class="gl-kpi-label"><span class="gl-kpi-icon"><i class="fas fa-repeat" aria-hidden="true"></i></span> Sessions per person</div>
                <div class="gl-kpi-value">{{ $perPerson }}</div>
            </div>
            <div class="gl-card gl-reveal" style="--i:4">
                <div class="gl-kpi-label"><span class="gl-kpi-icon"><i class="fas fa-file-import" aria-hidden="true"></i></span> In the bank, no session</div>
                <div class="gl-kpi-value">{{ $imported }}</div>
                <p class="gl-small gl-muted" style="margin:6px 0 0">Outside the grid: imported from EmailOctopus, joined the waitlist or asked for prompts.</p>
            </div>
        </div>

        <section class="gl-card gl-section gl-reveal" style="--i:5" aria-labelledby="grid-h">
            <div class="gl-card-head">
                <h2 id="grid-h">Retention by first session</h2>
                <span class="gl-small gl-muted">Darker means more came back</span>
            </div>
            @if ($rows->isEmpty())
                <div class="gl-empty">No session registrations yet.</div>
            @else
                <div class="gl-scroll">
                    <table class="rt-table">
                        <thead>
                            <tr>
                                <th scope="col">First session</th>
                                <th scope="col">People</th>
                                @foreach ($panels as $p)
                                    @if (! $loop->first)
                                        <th scope="col" title="{{ $p->tagline }}"><span>{{ \Illuminate\Support\Str::limit($p->tagline, 22) }}</span><small>{{ $p->event_date->format('M y') }}</small></th>
                                    @endif
                                @endforeach
                                <th scope="col">Any later</th>
                                <th scope="col">Unlocked prompts</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <th scope="row"><span>{{ $row['panel']->tagline }}</span><small>{{ $row['panel']->event_date->format('j M Y') }}</small></th>
                                    <td class="rt-size">{{ $row['size'] }}</td>
                                    @foreach ($panels as $p)
                                        @if (! $loop->first)
                                            @php($cell = $row['cells'][$p->id])
                                            @if ($cell === null)
                                                <td class="rt-na" aria-label="Not applicable"></td>
                                            @else
                                                <td @class(['rt-cell', 'is-dark' => $cell['pct'] >= 50]) style="--a:{{ $cell['pct'] / 100 }}; --i:{{ $loop->index }}" title="{{ $cell['count'] }} of {{ $row['size'] }}">
                                                    <span>{{ $cell['pct'] }}%</span>
                                                </td>
                                            @endif
                                        @endif
                                    @endforeach
                                    <td @class(['rt-cell', 'rt-sum', 'is-dark' => $row['returned']['pct'] >= 50]) style="--a:{{ $row['returned']['pct'] / 100 }}" title="{{ $row['returned']['count'] }} of {{ $row['size'] }}"><span>{{ $row['returned']['pct'] }}%</span></td>
                                    <td class="rt-cell rt-amber" style="--a:{{ $row['unlocked']['pct'] / 100 }}" title="{{ $row['unlocked']['count'] }} of {{ $row['size'] }}"><span>{{ $row['unlocked']['pct'] }}%</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</div>

@push('styles')
<style>
    .rt-table { width: 100%; border-collapse: separate; border-spacing: 4px; font-size: 0.85rem; }
    .rt-table thead th { font-family: 'IBM Plex Mono', monospace; font-size: 0.62rem; letter-spacing: 1px; text-transform: uppercase; color: var(--gl-muted); font-weight: 600; text-align: center; vertical-align: bottom; padding: 0 4px 6px; min-width: 76px; }
    .rt-table thead th:first-child { text-align: left; }
    .rt-table th span, .rt-table th small { display: block; }
    .rt-table th small { font-family: 'Karla', sans-serif; text-transform: none; letter-spacing: 0; font-weight: 500; opacity: .8; }
    .rt-table tbody th { text-align: left; font-weight: 700; color: var(--gl-ink); padding: 8px 10px 8px 0; min-width: 190px; }
    .rt-table tbody th small { color: var(--gl-muted); font-weight: 500; }
    .rt-size { text-align: center; font-weight: 700; color: var(--gl-deep); }
    .rt-cell {
        text-align: center; border-radius: 10px; padding: 12px 6px; font-weight: 700; font-variant-numeric: tabular-nums;
        background: rgba(3, 139, 137, calc(0.06 + var(--a) * 0.9));
        color: var(--gl-ink);
        animation: gl-rise .6s var(--gl-ease) both; animation-delay: calc(var(--i, 0) * 50ms);
    }
    .rt-cell.is-dark { color: #fff; }
    .rt-sum { box-shadow: inset 0 0 0 2px rgba(5, 88, 96, 0.25); }
    .rt-amber { background: rgba(238, 157, 29, calc(0.08 + var(--a) * 0.8)); }
    .rt-na { background: repeating-linear-gradient(45deg, rgba(5, 88, 96, 0.04) 0 6px, transparent 6px 12px); border-radius: 10px; }
    @media (prefers-reduced-motion: reduce) { .rt-cell { animation: none; } }
</style>
@endpush
@endsection
