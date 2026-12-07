@extends('layouts.aethryna')

@section('title', $campaign->title().' | Campaigns | Skills Co-op')
@section('meta_robots', 'noindex, nofollow')

@php($active = $campaign->activeRun())
@php($responses = $campaign->responses())

@if ($active)
    {{-- While it is going out, keep the count current without a script. --}}
    @push('styles')<meta http-equiv="refresh" content="20">@endpush
@endif

@section('content')
@include('admin._nav')

<div class="gl-stage">
    <div class="gl-wrap">
        @include('admin._glass-flash')

        <header class="gl-head gl-reveal">
            <div>
                <a href="{{ route('admin.campaigns.index') }}" class="gl-eyebrow" style="text-decoration:none">&larr; All campaigns</a>
                <h1 class="gl-title">{{ $campaign->title() }}</h1>
                <p class="gl-sub">{{ $campaign->description() }}</p>
            </div>
            <div class="gl-chips">
                <span class="gl-chip is-info">{{ $campaign->kind() }}</span>
                @switch($campaign->stage())
                    @case('draft') <span class="gl-chip is-warn">Not ready</span> @break
                    @case('ready') <span class="gl-chip is-ok">Ready to send</span> @break
                    @case('sending') <span class="gl-chip is-info"><span class="gl-pulse">Sending</span></span> @break
                    @default <span class="gl-chip">Sent to everyone</span>
                @endswitch
            </div>
        </header>

        <div class="cs-layout">
            <section class="gl-card gl-reveal cs-preview" style="--i:1" aria-labelledby="preview-h">
                <div class="gl-card-head">
                    <h2 id="preview-h">Preview</h2>
                    <span class="gl-small gl-muted">Shown with your name; each person sees their own.</span>
                </div>
                <iframe src="{{ route('admin.campaigns.preview', $campaign->key()) }}" title="Preview of the email" sandbox loading="lazy"></iframe>
            </section>

            <div class="cs-side">
                <section class="gl-card gl-card--deep gl-reveal" style="--i:2" aria-labelledby="send-h">
                    <span class="gl-eyebrow">Send</span>

                    @if ($active)
                        <h2 id="send-h" style="margin-top:6px">Going out now</h2>
                        <div class="gl-kpi-value">{{ $active->sent }} <span class="gl-small gl-muted">of {{ $active->total }}</span></div>
                        <div class="gl-bar" style="margin:12px 0; background:rgba(255,255,255,.18)" role="progressbar" aria-valuenow="{{ $active->progress() }}" aria-valuemin="0" aria-valuemax="100"><span style="width:{{ $active->progress() }}%"></span></div>
                        <p class="gl-small gl-muted">{{ $perMinute }} a minute. This page refreshes itself.@if ($active->failed) {{ $active->failed }} failed so far; see the log. @endif</p>
                        <form method="POST" action="{{ route('admin.campaigns.cancel', $campaign->key()) }}" onsubmit="return confirm('Stop sending? Anyone already emailed stays recorded.')">
                            @csrf
                            <button class="gl-btn gl-btn--ghost" type="submit">Stop sending</button>
                        </form>
                    @elseif ($blocker = $campaign->blocker())
                        <h2 id="send-h" style="margin-top:6px">Not ready yet</h2>
                        <p class="gl-sub">{{ $blocker }}</p>
                        @if ($campaign->editUrl())
                            <a href="{{ $campaign->editUrl() }}" class="gl-btn" style="margin-top:12px">Fix it</a>
                        @endif
                    @elseif ($pending->isEmpty())
                        <h2 id="send-h" style="margin-top:6px">Everyone has had it</h2>
                        <p class="gl-sub">When new people join the bank, they will show up here to send to.</p>
                    @else
                        <h2 id="send-h" style="margin-top:6px">{{ $pending->count() }} {{ $pending->count() === 1 ? 'person' : 'people' }} to email</h2>
                        <p class="gl-sub">Goes out {{ $perMinute }} a minute, about {{ (int) ceil($pending->count() / max(1, $perMinute)) }} min in all. Send yourself a test first.</p>

                        <form method="POST" action="{{ route('admin.campaigns.test', $campaign->key()) }}" style="margin:14px 0 18px">
                            @csrf
                            <button class="gl-btn gl-btn--ghost" type="submit"><i class="fas fa-flask" aria-hidden="true"></i> Send me a test</button>
                        </form>

                        <form method="POST" action="{{ route('admin.campaigns.send', $campaign->key()) }}" class="cs-confirm">
                            @csrf
                            <label for="confirm_count" class="gl-small">To confirm, type <strong>{{ $pending->count() }}</strong>, the number of people this will email</label>
                            <div class="cs-confirm-row">
                                <input id="confirm_count" name="confirm_count" inputmode="numeric" autocomplete="off" required value="{{ old('confirm_count') }}">
                                <button class="gl-btn" type="submit"><i class="fas fa-paper-plane" aria-hidden="true"></i> Send</button>
                            </div>
                        </form>
                    @endif
                </section>

                <section class="gl-card gl-reveal" style="--i:3" aria-labelledby="results-h">
                    <div class="gl-card-head"><h2 id="results-h">Results</h2></div>
                    <div class="cs-stats">
                        <div><div class="gl-kpi-value" data-gl-count="{{ $campaign->sentCount() }}">{{ $campaign->sentCount() }}</div><div class="gl-small gl-muted">sent</div></div>
                        <div><div class="gl-kpi-value">{{ $responses['unlocked'] }}</div><div class="gl-small gl-muted">unlocked prompts</div></div>
                        <div><div class="gl-kpi-value">{{ $responses['registered'] }}</div><div class="gl-small gl-muted">registered</div></div>
                        <div><div class="gl-kpi-value">{{ $responses['pitched'] }}</div><div class="gl-small gl-muted">pitched to speak</div></div>
                    </div>
                    <p class="gl-small gl-muted" style="margin:12px 0 0">Counted by matching what people did on the site after the first send from this page against the addresses it went to. There is no open tracking.</p>
                </section>

                @if ($pending->isNotEmpty())
                    <section class="gl-card gl-reveal" style="--i:4" aria-labelledby="who-h">
                        <div class="gl-card-head"><h2 id="who-h">Who gets it next</h2><span class="gl-chip is-plain">{{ $pending->count() }}</span></div>
                        <ul class="gl-list gl-small">
                            @foreach ($pending->take(12) as $person)
                                <li><span>{{ $person->name ?: '(no name)' }}</span><span class="gl-muted" style="margin-left:auto">{{ $person->email }}</span></li>
                            @endforeach
                        </ul>
                        @if ($pending->count() > 12)
                            <p class="gl-small gl-muted" style="margin:8px 0 0">And {{ $pending->count() - 12 }} more.</p>
                        @endif
                    </section>
                @endif
            </div>
        </div>

        @if ($runs->isNotEmpty())
            <section class="gl-card gl-section gl-reveal" style="--i:5" aria-labelledby="history-h">
                <div class="gl-card-head"><h2 id="history-h">Sends from this page</h2></div>
                <div class="gl-scroll">
                    <table class="gl-table">
                        <thead><tr><th>Started</th><th>By</th><th>Sent</th><th>Failed</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($runs as $run)
                                <tr>
                                    <td>{{ $run->created_at->timezone('Europe/London')->format('j M Y, H:i') }}</td>
                                    <td>{{ $run->starter?->name ?? 'Unknown' }}</td>
                                    <td>{{ $run->sent }} of {{ $run->total }}</td>
                                    <td>{{ $run->failed }}</td>
                                    <td><span @class(['gl-chip', 'is-ok' => $run->status === 'done', 'is-info' => $run->isActive(), 'is-warn' => $run->status === 'cancelled'])>{{ ucfirst($run->status) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</div>

@push('styles')
<style>
    .cs-layout { display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr); gap: 18px; align-items: start; }
    .cs-side { display: grid; gap: 18px; }
    .cs-preview iframe { width: 100%; height: 760px; border: 0; border-radius: 14px; background: #fff; }
    .cs-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
    .cs-stats .gl-kpi-value { font-size: 1.7rem; margin-top: 0; }
    .cs-confirm label { display: block; margin-bottom: 8px; color: rgba(232, 245, 243, 0.85); }
    .cs-confirm-row { display: flex; gap: 10px; }
    .cs-confirm input {
        flex: 1; min-width: 0; border-radius: 100px; border: 1px solid rgba(255, 255, 255, 0.3);
        background: rgba(255, 255, 255, 0.12); color: #fff; padding: 10px 16px; font-size: 1rem;
    }
    .cs-confirm input:focus { outline: 3px solid var(--gl-amber); outline-offset: 2px; }
    @media (max-width: 980px) {
        .cs-layout { grid-template-columns: minmax(0, 1fr); }
        .cs-preview { order: 2; }
        .cs-preview iframe { height: 560px; }
    }
    @media (max-width: 480px) { .cs-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
@endpush
@endsection
