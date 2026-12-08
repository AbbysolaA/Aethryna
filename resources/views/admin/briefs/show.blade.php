@extends('layouts.aethryna')

@section('title', $brief->organisation.' brief | Admin | Skills Co-op')
@section('meta_robots', 'noindex, nofollow')

@section('content')
@include('admin._nav')

@php
    $london = fn ($d) => $d?->timezone('Europe/London')->format('j M Y, H:i');
    $first = trim(strtok($brief->contact_name, ' ')) ?: $brief->contact_name;
@endphp

<div class="gl-stage">
    <div class="gl-wrap">
        @include('admin._glass-flash')

        <header class="gl-head gl-reveal">
            <div>
                <a href="{{ route('admin.briefs.index') }}" class="gl-eyebrow" style="text-decoration:none">&larr; All briefs</a>
                <h1 class="gl-title">{{ $brief->organisation }}</h1>
                <p class="gl-sub">From {{ $brief->contact_name }} &middot; <a href="{{ route('admin.people.show', rawurlencode($brief->email)) }}">{{ $brief->email }}</a> &middot; {{ $london($brief->created_at) }}</p>
            </div>
            <div class="gl-chips">
                <span @class(['gl-chip', 'is-warn' => in_array($brief->status, ['new', 'needs_answer']), 'is-info' => $brief->status === 'ready', 'is-ok' => $brief->status === 'matched'])>{{ $brief->statusLabel() }}</span>
                @if ($brief->isStale())<span class="gl-chip is-bad">Waiting since {{ $brief->inStageSince()->format('j M') }}</span>@endif
            </div>
        </header>

        <div class="bs-layout">
            <div class="bs-main">
                <section class="gl-card gl-reveal" style="--i:1" aria-labelledby="brief-h">
                    <div class="gl-card-head">
                        <h2 id="brief-h">The brief</h2>
                        @if ($brief->requested_track)
                            <span class="gl-chip is-plain">They suggested: {{ $brief->requested_track === 'Not sure' ? 'not sure' : $brief->requested_track }}</span>
                        @endif
                    </div>
                    <div class="bs-message">{!! nl2br(e($brief->message)) !!}</div>
                    @if ($brief->utm_source)
                        <p class="gl-small gl-muted" style="margin:12px 0 0">Came via {{ \App\Support\TrafficSource::label($brief->utm_source) }}{{ $brief->utm_campaign ? ' ('.$brief->utm_campaign.')' : '' }}</p>
                    @endif
                </section>

                <section class="gl-card gl-reveal" style="--i:2" aria-labelledby="msg-h">
                    <div class="gl-card-head"><h2 id="msg-h">Email {{ $first }}</h2></div>
                    <form method="POST" action="{{ route('admin.briefs.message', $brief) }}" class="bs-form">
                        @csrf
                        <label>Subject
                            <input name="subject" required maxlength="150" value="{{ old('subject', 'A question about your brief') }}">
                        </label>
                        <label>Message
                            <textarea name="message" rows="7" required maxlength="5000">{{ old('message', "Hi {$first},\n\nThank you for sending us a brief for the Skills Co-op founding cohort.\n\n\n\nBest wishes,\n".auth()->user()->name."\nSkills Co-op") }}</textarea>
                        </label>
                        <label class="bs-check"><input type="checkbox" name="question" value="1" {{ old('question', in_array($brief->status, ['new', 'ready'])) ? 'checked' : '' }}> This asks them a question (moves the brief to Needs an answer)</label>
                        <div><button class="gl-btn" type="submit"><i class="fas fa-paper-plane" aria-hidden="true"></i> Send</button></div>
                        <p class="gl-small gl-muted" style="margin:0">Sent exactly as written. Replies go to {{ config('organisation.email') }}, which also gets a copy.</p>
                    </form>
                </section>

                <section class="gl-card gl-reveal" style="--i:3" aria-labelledby="hist-h">
                    <div class="gl-card-head"><h2 id="hist-h">History</h2></div>
                    <form method="POST" action="{{ route('admin.briefs.note', $brief) }}" class="bs-note-form">
                        @csrf
                        <label class="pl-sr" for="note-body">Add a note</label>
                        <textarea id="note-body" name="body" rows="2" required placeholder="Add a note: a call, a decision, anything the next person should know"></textarea>
                        <button class="gl-btn gl-btn--ghost" type="submit">Add note</button>
                    </form>
                    <ol class="bs-history">
                        @foreach ($brief->notes as $note)
                            <li class="is-{{ $note->kind }}">
                                <span class="bs-dot" aria-hidden="true"><i class="fas {{ ['email' => 'fa-envelope', 'change' => 'fa-arrows-rotate'][$note->kind] ?? 'fa-pen' }}"></i></span>
                                <div>
                                    <p class="gl-small gl-muted">{{ $note->author?->name ?? 'Someone' }} &middot; {{ $london($note->created_at) }}{{ $note->kind === 'email' ? ' · emailed '.$first : '' }}</p>
                                    @if ($note->subject)<strong>{{ $note->subject }}</strong>@endif
                                    <div class="bs-note-body">{!! nl2br(e($note->body)) !!}</div>
                                </div>
                            </li>
                        @endforeach
                        <li class="is-start">
                            <span class="bs-dot" aria-hidden="true"><i class="fas fa-inbox"></i></span>
                            <div><p class="gl-small gl-muted">{{ $london($brief->created_at) }}</p>Brief received from the partners page.</div>
                        </li>
                    </ol>
                </section>
            </div>

            <aside class="bs-side">
                <section class="gl-card gl-card--deep gl-reveal" style="--i:2" aria-labelledby="match-h">
                    <span class="gl-eyebrow">Where it is</span>
                    <h2 id="match-h" style="margin:6px 0 14px">Match and review</h2>
                    <form method="POST" action="{{ route('admin.briefs.update', $brief) }}" class="bs-form bs-form--deep">
                        @csrf
                        @method('PATCH')
                        <label>Stage
                            <select name="status">
                                @foreach (\App\Models\PartnerBrief::STATUSES as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $brief->status) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Open question <span class="bs-opt">(what we are waiting to hear)</span>
                            <textarea name="open_question" rows="2">{{ old('open_question', $brief->open_question) }}</textarea>
                        </label>
                        <label>Matched track
                            <select name="matched_track">
                                <option value="">Not matched yet</option>
                                @foreach ($tracks as $t)
                                    <option value="{{ $t }}" @selected(old('matched_track', $brief->matched_track) === $t)>{{ $t }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Cohort
                            <input name="cohort" list="cohorts" value="{{ old('cohort', $brief->cohort) }}" placeholder="Founding cohort, January 2027">
                            <datalist id="cohorts">@foreach ($cohorts as $c)<option value="{{ $c }}">@endforeach</datalist>
                        </label>
                        <label>Reviews the result
                            <select name="reviewer_id">
                                <option value="">Nobody yet</option>
                                @foreach ($reviewers as $r)
                                    <option value="{{ $r->id }}" @selected((string) old('reviewer_id', $brief->reviewer_id) === (string) $r->id)>{{ $r->name }} ({{ $r->role }})</option>
                                @endforeach
                            </select>
                        </label>
                        <button class="gl-btn" type="submit">Save</button>
                        <p class="gl-small gl-muted" style="margin:0">Matched needs a track and a reviewer. Every change is recorded in the history.</p>
                    </form>
                </section>

                <section class="gl-card gl-reveal" style="--i:3">
                    <span class="gl-eyebrow">Stages</span>
                    <ol class="bs-stages">
                        @foreach (\App\Models\PartnerBrief::STATUSES as $value => $label)
                            @continue($value === 'declined' && $brief->status !== 'declined')
                            <li @class(['is-now' => $brief->status === $value])>{{ $label }}</li>
                        @endforeach
                    </ol>
                </section>
            </aside>
        </div>
    </div>
</div>

@push('styles')
<style>
    .bs-layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 18px; align-items: start; }
    .bs-main, .bs-side { display: grid; gap: 18px; min-width: 0; }
    .bs-side { position: sticky; top: 84px; }
    .bs-message { font-size: 1rem; line-height: 1.6; color: var(--gl-ink); white-space: normal; }
    .bs-form { display: grid; gap: 12px; }
    .bs-form label { display: grid; gap: 6px; font-weight: 700; font-size: 0.85rem; color: var(--gl-ink); }
    .bs-form input, .bs-form select, .bs-form textarea, .bs-note-form textarea {
        width: 100%; border: 1px solid var(--gl-line); border-radius: 12px; padding: 10px 12px; font: inherit; font-weight: 400;
        background: rgba(255, 255, 255, 0.85); color: var(--gl-ink);
    }
    .bs-form input:focus, .bs-form select:focus, .bs-form textarea:focus, .bs-note-form textarea:focus { outline: 3px solid var(--gl-amber); outline-offset: 1px; }
    .bs-form--deep label { color: #e8f5f3; }
    .bs-form--deep input, .bs-form--deep select, .bs-form--deep textarea { background: rgba(255, 255, 255, 0.92); border-color: transparent; }
    .bs-opt { font-weight: 400; opacity: .75; }
    .bs-check { display: flex !important; grid-template-columns: none; align-items: center; gap: 8px !important; font-weight: 400 !important; }
    .bs-check input { width: auto; }
    .bs-note-form { display: flex; gap: 10px; align-items: flex-start; margin-bottom: 14px; }
    .bs-note-form textarea { flex: 1; }
    .bs-history { list-style: none; margin: 0; padding: 0; display: grid; gap: 4px; }
    .bs-history li { display: flex; gap: 12px; padding: 10px 0; border-top: 1px solid var(--gl-line); }
    .bs-history li:first-child { border-top: 0; }
    .bs-history p { margin: 0 0 3px; }
    .bs-dot { width: 30px; height: 30px; border-radius: 10px; display: grid; place-items: center; flex: none; background: rgba(3, 139, 137, 0.1); color: var(--gl-teal); font-size: 0.8rem; }
    .bs-history li.is-email .bs-dot { background: rgba(238, 157, 29, 0.18); color: var(--gl-amber-ink); }
    .bs-history li.is-change .bs-dot { background: rgba(85, 112, 112, 0.12); color: var(--gl-muted); }
    .bs-note-body { color: var(--gl-text); font-size: 0.92rem; }
    .bs-stages { list-style: none; margin: 10px 0 0; padding: 0; display: grid; gap: 6px; counter-reset: st; }
    .bs-stages li { counter-increment: st; display: flex; gap: 10px; align-items: center; color: var(--gl-muted); font-weight: 600; font-size: 0.9rem; }
    .bs-stages li::before { content: counter(st); width: 24px; height: 24px; border-radius: 8px; display: grid; place-items: center; background: rgba(5, 88, 96, 0.08); font-size: 0.75rem; }
    .bs-stages li.is-now { color: var(--gl-ink); }
    .bs-stages li.is-now::before { background: var(--gl-deep); color: #fff; }
    .pl-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); }
    @media (max-width: 1100px) {
        .bs-layout { grid-template-columns: minmax(0, 1fr); }
        .bs-side { position: static; }
    }
    @media (max-width: 560px) { .bs-note-form { flex-direction: column; } .bs-note-form .gl-btn { align-self: flex-start; } }
</style>
@endpush
@endsection
