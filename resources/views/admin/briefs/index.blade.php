@extends('layouts.aethryna')

@section('title', 'Partner briefs | Admin | Skills Co-op')
@section('meta_robots', 'noindex, nofollow')

@section('content')
@include('admin._nav')

<div class="gl-stage">
    <div class="gl-wrap">
        @include('admin._glass-flash')

        <header class="gl-head gl-reveal">
            <div>
                <span class="gl-eyebrow">Partners</span>
                <h1 class="gl-title">Partner <em>briefs</em></h1>
                <p class="gl-sub">Every brief sent from the partners page, from the moment it arrives to the track it is matched to and who reviews the result. Open one to match it, ask the partner a question or add a note.</p>
            </div>
            <nav class="gl-chips" aria-label="Filter by track">
                <a href="{{ route('admin.briefs.index') }}" @class(['gl-chipbtn', 'is-on' => ! $track])>All tracks <span class="gl-count">{{ $total }}</span></a>
                @foreach ($tracks as $t)
                    <a href="{{ route('admin.briefs.index', ['track' => $t]) }}" @class(['gl-chipbtn', 'is-on' => $track === $t])>{{ $t }}</a>
                @endforeach
            </nav>
        </header>

        @if ($total === 0)
            <div class="gl-card gl-empty gl-reveal">No briefs yet. They arrive here from the "Send us a brief" form on <a href="{{ route('partners') }}">the partners page</a>.</div>
        @else
            <div class="pb-board gl-scroll">
                @foreach ($columns as $status => $label)
                    <section class="pb-col gl-reveal" style="--i:{{ $loop->index + 1 }}" aria-labelledby="col-{{ $status }}">
                        <header class="pb-col-head">
                            <h2 id="col-{{ $status }}">{{ $label }}</h2>
                            <span class="gl-chip is-plain">{{ $board[$status]->count() }}</span>
                        </header>
                        @forelse ($board[$status] as $brief)
                            <a href="{{ route('admin.briefs.show', $brief) }}" @class(['gl-card', 'pb-item', 'is-stale' => $brief->isStale()])>
                                <h3>{{ $brief->organisation }}</h3>
                                <p class="gl-small gl-muted pb-who">{{ $brief->contact_name }}</p>
                                <p class="gl-small pb-excerpt">{{ \Illuminate\Support\Str::limit($brief->message, 90) }}</p>
                                <div class="gl-chips">
                                    @if ($brief->matched_track)
                                        <span class="gl-chip is-ok">{{ $brief->matched_track }}</span>
                                    @elseif ($brief->requested_track)
                                        <span class="gl-chip is-plain" title="What the partner suggested">{{ $brief->requested_track === 'Not sure' ? 'Track not chosen' : $brief->requested_track }}</span>
                                    @endif
                                    @if ($brief->reviewer)
                                        <span class="gl-chip is-info">{{ $brief->reviewer->name }}</span>
                                    @endif
                                </div>
                                @if ($brief->status === 'needs_answer' && $brief->open_question)
                                    <p class="gl-small pb-question"><i class="fas fa-circle-question" aria-hidden="true"></i> {{ \Illuminate\Support\Str::limit($brief->open_question, 80) }}</p>
                                @endif
                                <p class="gl-small gl-muted pb-age">
                                    @if ($brief->isStale())<span class="pb-stale">Waiting {{ $brief->inStageSince()->diffForHumans(['parts' => 1, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]) }}</span>
                                    @else {{ $brief->inStageSince()->diffForHumans() }} @endif
                                </p>
                            </a>
                        @empty
                            <p class="gl-empty gl-small">None.</p>
                        @endforelse
                    </section>
                @endforeach
            </div>
        @endif
    </div>
</div>

@push('styles')
<style>
    .pb-board { display: grid; grid-template-columns: repeat(5, minmax(210px, 1fr)); gap: 14px; align-items: start; padding-bottom: 6px; }
    .pb-col { background: rgba(255, 255, 255, 0.32); border: 1px solid rgba(255, 255, 255, 0.6); border-radius: 22px; padding: 12px; min-height: 180px; }
    .pb-col-head { display: flex; align-items: center; justify-content: space-between; padding: 4px 6px 10px; }
    .pb-col-head h2 { font-family: 'Outfit', sans-serif; font-size: 0.98rem; font-weight: 600; color: var(--gl-ink); margin: 0; }
    .pb-item { display: block; padding: 14px; margin-bottom: 10px; border-radius: 16px; }
    .pb-item h3 { font-size: 0.95rem; line-height: 1.3; }
    .pb-who { margin: 2px 0 6px; }
    .pb-excerpt { margin: 0 0 8px; color: var(--gl-text); }
    .pb-question { margin: 8px 0 0; color: var(--gl-amber-ink); }
    .pb-age { margin: 8px 0 0; }
    .pb-item .gl-chip { white-space: normal; }
    .pb-item.is-stale { box-shadow: var(--gl-shadow), inset 3px 0 0 var(--gl-amber); }
    .pb-stale { color: var(--gl-amber-ink); font-weight: 700; }
</style>
@endpush
@endsection
