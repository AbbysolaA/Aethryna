@extends('layouts.aethryna')

@section('title', 'Referrals | Admin | Skills Co-op')
@section('meta_robots', 'noindex, nofollow')

@section('content')
@include('admin._nav')

<div class="gl-stage">
    <div class="gl-wrap">
        @include('admin._glass-flash')

        <header class="gl-head gl-reveal">
            <div>
                <span class="gl-eyebrow">Partners</span>
                <h1 class="gl-title">Referrals, <em>followed up</em></h1>
                <p class="gl-sub">Everyone referred through the referral form, by a partner or by themselves. Each one shows who is following it up, what happens next and when. Lists show first names only.</p>
            </div>
            <nav class="gl-chips" aria-label="Filter by who they are">
                <a href="{{ route('admin.referrals.index') }}" @class(['gl-chipbtn', 'is-on' => ! $cohort])>Everyone <span class="gl-count">{{ $total }}</span></a>
                @foreach ($cohorts as $key => $label)
                    <a href="{{ route('admin.referrals.index', ['cohort' => $key]) }}" @class(['gl-chipbtn', 'is-on' => $cohort === $key]) title="{{ $label }}">{{ ['neet' => 'NEET', 'justice' => 'Justice', 'returner' => 'Returners', 'unsure' => 'Not sure'][$key] }}</a>
                @endforeach
            </nav>
        </header>

        @if ($overdue)
            <div class="gl-card gl-flash gl-reveal" role="status" style="border-left:4px solid var(--gl-amber)">
                <i class="fas fa-clock" style="color:var(--gl-amber)" aria-hidden="true"></i>
                {{ $overdue }} {{ $overdue === 1 ? 'referral is' : 'referrals are' }} past {{ $overdue === 1 ? 'its' : 'their' }} follow-up. They are marked below.
            </div>
        @endif

        @if ($total === 0)
            <div class="gl-card gl-empty gl-reveal">No referrals yet. They arrive here from <a href="{{ route('referral.create') }}">the referral form</a>.</div>
        @else
            <div class="rf-board gl-scroll">
                @foreach ($columns as $status => $label)
                    <section class="rf-col gl-reveal" style="--i:{{ $loop->index + 1 }}" aria-labelledby="col-{{ $status }}">
                        <header class="rf-col-head">
                            <h2 id="col-{{ $status }}">{{ $label }}</h2>
                            <span class="gl-chip is-plain">{{ $board[$status]->count() }}</span>
                        </header>
                        @forelse ($board[$status] as $r)
                            <a href="{{ route('admin.referrals.show', $r) }}" @class(['gl-card', 'rf-item', 'is-overdue' => $r->isOverdue()])>
                                <h3>{{ $r->personLabel() }}</h3>
                                <p class="gl-small gl-muted rf-by">
                                    @if ($r->is_self_referral) Referred themselves @else From {{ $r->referrer_name }}{{ $r->referrer_organisation ? ', '.$r->referrer_organisation : '' }} @endif
                                </p>
                                <div class="gl-chips">
                                    @if ($r->cohort && $r->cohort !== 'unsure')<span class="gl-chip is-plain">{{ ['neet' => 'NEET', 'justice' => 'Justice', 'returner' => 'Returner'][$r->cohort] ?? $r->cohort }}</span>@endif
                                    @if ($r->assignee)<span class="gl-chip is-info">{{ $r->assignee->name }}</span>@else<span class="gl-chip is-warn">Nobody assigned</span>@endif
                                    @if ($r->status === 'closed' && $r->outcome)<span class="gl-chip is-plain">{{ \Illuminate\Support\Str::limit($r->outcomeLabel(), 28) }}</span>@endif
                                </div>
                                @if ($r->next_step && in_array($r->status, ['new', 'contacted']))
                                    <p class="gl-small rf-next"><i class="fas fa-arrow-right" aria-hidden="true"></i> {{ \Illuminate\Support\Str::limit($r->next_step, 70) }}</p>
                                @endif
                                <p class="gl-small gl-muted rf-age">
                                    @if ($r->isOverdue())
                                        <span class="rf-late">{{ $r->follow_up_on ? 'Follow-up was due '.$r->follow_up_on->format('j M') : 'Waiting '.$r->inStageSince()->diffForHumans(['parts' => 1, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]) }}</span>
                                    @elseif ($r->follow_up_on && in_array($r->status, ['new', 'contacted']))
                                        Follow up {{ $r->follow_up_on->format('j M') }}
                                    @else
                                        {{ $r->inStageSince()->diffForHumans() }}
                                    @endif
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
    .rf-board { display: grid; grid-template-columns: repeat(4, minmax(220px, 1fr)); gap: 14px; align-items: start; padding-bottom: 6px; }
    .rf-col { background: rgba(255, 255, 255, 0.32); border: 1px solid rgba(255, 255, 255, 0.6); border-radius: 22px; padding: 12px; min-height: 180px; }
    .rf-col-head { display: flex; align-items: center; justify-content: space-between; padding: 4px 6px 10px; }
    .rf-col-head h2 { font-family: 'Outfit', sans-serif; font-size: 0.98rem; font-weight: 600; color: var(--gl-ink); margin: 0; }
    .rf-item { display: block; padding: 14px; margin-bottom: 10px; border-radius: 16px; }
    .rf-item h3 { font-size: 0.98rem; }
    .rf-by { margin: 2px 0 8px; }
    .rf-item .gl-chip { white-space: normal; }
    .rf-next { margin: 8px 0 0; color: var(--gl-deep); }
    .rf-age { margin: 8px 0 0; }
    .rf-item.is-overdue { box-shadow: var(--gl-shadow), inset 3px 0 0 var(--gl-amber); }
    .rf-late { color: var(--gl-amber-ink); font-weight: 700; }
</style>
@endpush
@endsection
