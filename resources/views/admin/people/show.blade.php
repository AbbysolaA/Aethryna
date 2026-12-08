@extends('layouts.aethryna')

@section('title', ($name ?: $email).' | Admin | Skills Co-op')
@section('meta_robots', 'noindex, nofollow')

@section('content')
@include('admin._nav')

@php
    $london = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->timezone('Europe/London')->format('j M Y') : '';
@endphp

<div class="gl-stage">
    <div class="gl-wrap">
        <div class="gl-card gl-card--deep pp-hero gl-reveal">
            <div class="pp-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($name ?: $email, 0, 1)) }}</div>
            <div style="flex:1; min-width:0">
                <span class="gl-eyebrow">Person</span>
                <h1 class="gl-title" style="color:#fff">{{ $name ?: 'No name given' }}</h1>
                <p class="gl-sub" style="word-break:break-all">{{ $email }}</p>
            </div>
            <div class="gl-chips">
                @if ($channel) <span class="gl-chip is-plain" style="background:rgba(255,255,255,.14); color:#fff">First came via {{ $channel }}</span> @endif
                @if ($since) <span class="gl-chip is-plain" style="background:rgba(255,255,255,.14); color:#fff">Since {{ $london($since) }}</span> @endif
                @if ($user) <span class="gl-chip is-plain" style="background:rgba(255,255,255,.14); color:#fff">Account: {{ $user->role }}</span> @endif
            </div>
        </div>

        <div class="gl-grid gl-grid-4 gl-section">
            @foreach ([['Sessions', $registrations->whereNotNull('panel_session_id')->pluck('panel_session_id')->unique()->count(), 'fa-ticket'], ['Prompt unlocks', $unlocks->count(), 'fa-unlock-keyhole'], ['Emails from campaigns', $emails->count(), 'fa-paper-plane'], ['Applications and briefs', $pitches->count() + $jobs->count() + $volunteering->count() + $briefs->count() + $referrals->count(), 'fa-file-signature']] as $i => [$label, $value, $icon])
                <div class="gl-card gl-reveal" style="--i:{{ $i + 1 }}">
                    <div class="gl-kpi-label"><span class="gl-kpi-icon"><i class="fas {{ $icon }}" aria-hidden="true"></i></span>{{ $label }}</div>
                    <div class="gl-kpi-value">{{ $value }}</div>
                </div>
            @endforeach
        </div>

        <div class="gl-grid gl-grid-2 gl-section">
            <section class="gl-card gl-reveal" style="--i:5">
                <div class="gl-card-head"><h2>Session registrations</h2></div>
                @forelse ($registrations as $r)
                    <ul class="gl-list"><li>
                        <span><strong>{{ $r->panelSession?->tagline ?? ($r->notes ?: 'No session') }}</strong><br>
                        <span class="gl-small gl-muted">{{ $r->interestLabel() }}{{ $r->attributionLabel() ? ' · '.$r->attributionLabel() : '' }}{{ $r->wants_to_speak ? ' · offered to speak' : '' }}</span></span>
                        <span class="gl-small gl-muted" style="margin-left:auto">{{ $london($r->created_at) }}</span>
                    </li></ul>
                @empty
                    <p class="gl-muted gl-small">None.</p>
                @endforelse
            </section>

            <section class="gl-card gl-reveal" style="--i:6">
                <div class="gl-card-head"><h2>Emails they have had</h2></div>
                @forelse ($emails as $e)
                    <ul class="gl-list"><li><span>{{ $e['what'] }}</span><span class="gl-small gl-muted" style="margin-left:auto">{{ $london($e['when']) }}</span></li></ul>
                @empty
                    <p class="gl-muted gl-small">No campaign emails recorded.</p>
                @endforelse
            </section>

            <section class="gl-card gl-reveal" style="--i:7">
                <div class="gl-card-head"><h2>Prompt unlocks</h2></div>
                @forelse ($unlocks as $u)
                    <ul class="gl-list"><li>
                        <span>{{ optional(\App\Models\PanelSession::find($u->panel_session_id))->tagline }}<br><span class="gl-small gl-muted">via {{ $u->sourceLabel() }}{{ $u->opted_in ? ' · joined the list' : '' }}</span></span>
                        <span class="gl-small gl-muted" style="margin-left:auto">{{ $london($u->created_at) }}</span>
                    </li></ul>
                @empty
                    <p class="gl-muted gl-small">None.</p>
                @endforelse
            </section>

            <section class="gl-card gl-reveal" style="--i:8">
                <div class="gl-card-head"><h2>Applications, referrals, briefs and assessments</h2></div>
                <ul class="gl-list">
                    @foreach ($pitches as $p)
                        <li><span>Speaker pitch <span class="gl-chip is-plain">{{ $p->statusLabel() }}</span></span><a href="{{ route('admin.speaker-applications.show', $p) }}" style="margin-left:auto">Open</a></li>
                    @endforeach
                    @foreach ($jobs as $j)
                        <li><span>Job application <span class="gl-chip is-plain">{{ ucfirst($j->status) }}</span></span><a href="{{ route('admin.job-applications.index') }}" style="margin-left:auto">Open</a></li>
                    @endforeach
                    @foreach ($volunteering as $v)
                        <li><span>Volunteering <span class="gl-chip is-plain">{{ ucfirst($v->status) }}</span></span><a href="{{ route('admin.volunteers.index') }}" style="margin-left:auto">Open</a></li>
                    @endforeach
                    @foreach ($referrals as $rf)
                        <li><span>{{ strtolower((string) $rf->referrer_email) === $email ? 'Referred '.$rf->referred_first_name : 'Was referred'.($rf->is_self_referral ? ' (self)' : ' by '.$rf->referrer_name) }} <span class="gl-chip is-plain">{{ $rf->statusLabel() }}</span></span><a href="{{ route('admin.referrals.show', $rf) }}" style="margin-left:auto">Open</a></li>
                    @endforeach
                    @foreach ($briefs as $b)
                        <li><span>Partner brief: {{ $b->organisation }} <span class="gl-chip is-plain">{{ $b->statusLabel() }}</span></span><a href="{{ route('admin.briefs.show', $b) }}" style="margin-left:auto">Open</a></li>
                    @endforeach
                    @foreach ($assessments as $a)
                        <li><span>Assessment <span class="gl-chip is-plain">{{ ucfirst($a->status) }}</span></span><a href="{{ route('admin.assessments.show', $a) }}" style="margin-left:auto">Open</a></li>
                    @endforeach
                    @if ($pitches->isEmpty() && $jobs->isEmpty() && $volunteering->isEmpty() && $assessments->isEmpty() && $briefs->isEmpty() && $referrals->isEmpty())
                        <li class="gl-muted gl-small">None.</li>
                    @endif
                </ul>
            </section>
        </div>
    </div>
</div>

@push('styles')
<style>
    .pp-hero { display: flex; align-items: center; gap: 20px; flex-wrap: wrap; padding: 28px; }
    .pp-avatar { width: 68px; height: 68px; border-radius: 22px; display: grid; place-items: center; font: 600 1.8rem 'Outfit', sans-serif; color: var(--gl-deep); background: linear-gradient(135deg, #9fe3d9, #f6d79b); }
    .pp-hero .gl-sub { color: rgba(232, 245, 243, 0.85); }
</style>
@endpush
@endsection
