@extends('layouts.aethryna')

@section('title', 'Referral: '.$referral->referred_first_name.' | Admin | Skills Co-op')
@section('meta_robots', 'noindex, nofollow')

@section('content')
@include('admin._nav')

@php
    $london = fn ($d) => $d?->timezone('Europe/London')->format('j M Y, H:i');
    $referrerFirst = trim(strtok($referral->referrer_name, ' ')) ?: $referral->referrer_name;
    $personEmail = $referral->referredEmail();
    $me = auth()->user()->name;
    $defaultTo = old('to', ! $referral->is_self_referral || ! $personEmail ? 'referrer' : 'person');
@endphp

<div class="gl-stage">
    <div class="gl-wrap">
        @include('admin._glass-flash')

        <header class="gl-head gl-reveal">
            <div>
                <a href="{{ route('admin.referrals.index') }}" class="gl-eyebrow" style="text-decoration:none">&larr; All referrals</a>
                <h1 class="gl-title">{{ $referral->personLabel() }}</h1>
                <p class="gl-sub">Referred {{ $london($referral->created_at) }}@if (! $referral->is_self_referral) by {{ $referral->referrer_name }}{{ $referral->referrer_role ? ' ('.$referral->referrer_role.')' : '' }}{{ $referral->referrer_organisation ? ', '.$referral->referrer_organisation : '' }}@endif</p>
            </div>
            <div class="gl-chips">
                <span @class(['gl-chip', 'is-warn' => $referral->status === 'new', 'is-info' => $referral->status === 'contacted', 'is-ok' => $referral->status === 'enrolled'])>{{ $referral->statusLabel() }}</span>
                @if ($referral->isOverdue())<span class="gl-chip is-bad">{{ $referral->follow_up_on ? 'Follow-up was due '.$referral->follow_up_on->format('j M') : 'Waiting since '.$referral->inStageSince()->format('j M') }}</span>@endif
            </div>
        </header>

        <div class="bs-layout">
            <div class="bs-main">
                <section class="gl-card gl-reveal" style="--i:1" aria-labelledby="who-h">
                    <div class="gl-card-head"><h2 id="who-h">About the referral</h2></div>
                    <dl class="rf-facts">
                        <div><dt>Who</dt><dd>{{ $referral->referred_first_name }}{{ $referral->is_self_referral ? ', referring themselves' : '' }}</dd></div>
                        <div><dt>Group</dt><dd>{{ $referral->cohortLabel() ?? 'Not given' }}</dd></div>
                        <div><dt>Contact</dt><dd>
                            @if ($referral->details_removed_at)
                                Removed {{ $referral->details_removed_at->format('j M Y') }}
                            @elseif ($referral->referred_contact)
                                {{ $referral->referred_contact }}
                            @elseif (! $referral->consent_confirmed)
                                Not given: the referrer did not confirm consent, so we contact them, not {{ $referral->referred_first_name }}
                            @else
                                Not given
                            @endif
                        </dd></div>
                        @unless ($referral->is_self_referral)
                            <div><dt>Referrer</dt><dd>{{ $referral->referrer_name }} &middot; <a href="{{ route('admin.people.show', rawurlencode(strtolower($referral->referrer_email))) }}">{{ $referral->referrer_email }}</a></dd></div>
                        @endunless
                    </dl>
                    @if ($referral->context)
                        <div class="bs-message" style="margin-top:12px">{!! nl2br(e($referral->context)) !!}</div>
                    @endif
                </section>

                <section class="gl-card gl-reveal" style="--i:2" aria-labelledby="msg-h">
                    <div class="gl-card-head"><h2 id="msg-h">Send an email</h2></div>
                    <form method="POST" action="{{ route('admin.referrals.message', $referral) }}" class="bs-form">
                        @csrf
                        <fieldset class="rf-to">
                            <legend class="gl-small" style="font-weight:700">To</legend>
                            @unless ($referral->is_self_referral)
                                <label><input type="radio" name="to" value="referrer" @checked($defaultTo === 'referrer')> {{ $referral->referrer_name }}, who made the referral</label>
                            @endunless
                            @if ($personEmail)
                                <label><input type="radio" name="to" value="person" @checked($defaultTo === 'person')> {{ $referral->referred_first_name }} ({{ $personEmail }})</label>
                            @elseif (! $referral->is_self_referral)
                                <p class="gl-small gl-muted" style="margin:0">{{ $referral->referred_first_name }} has no email we may use{{ $referral->referred_contact ? ' (their contact is a phone number)' : '' }}.</p>
                            @endif
                        </fieldset>
                        <label>Subject
                            <input name="subject" required maxlength="150" value="{{ old('subject', $referral->is_self_referral ? 'Your Skills Co-op referral' : 'Your referral to Skills Co-op') }}">
                        </label>
                        <label>Message
                            <textarea name="message" rows="7" required maxlength="5000">{{ old('message', 'Hi '.($referral->is_self_referral ? $referral->referred_first_name : $referrerFirst).",\n\n".($referral->is_self_referral ? 'Thank you for getting in touch with Skills Co-op.' : 'Thank you for the referral.')."\n\n\n\nBest wishes,\n{$me}\nSkills Co-op") }}</textarea>
                        </label>
                        <div><button class="gl-btn" type="submit"><i class="fas fa-paper-plane" aria-hidden="true"></i> Send</button></div>
                        <p class="gl-small gl-muted" style="margin:0">Sent exactly as written. Writing to the person referred moves a new referral to Contacted. Replies go to {{ config('organisation.email') }}.</p>
                    </form>
                </section>

                <section class="gl-card gl-reveal" style="--i:3" aria-labelledby="hist-h">
                    <div class="gl-card-head"><h2 id="hist-h">History</h2></div>
                    <form method="POST" action="{{ route('admin.referrals.note', $referral) }}" class="bs-note-form">
                        @csrf
                        <label class="pl-sr" for="note-body">Add a note</label>
                        <textarea id="note-body" name="body" rows="2" required placeholder="Add a note: a call, a message left, a decision"></textarea>
                        <button class="gl-btn gl-btn--ghost" type="submit">Add note</button>
                    </form>
                    <ol class="bs-history">
                        @foreach ($referral->notes as $note)
                            <li class="is-{{ $note->kind }}">
                                <span class="bs-dot" aria-hidden="true"><i class="fas {{ ['email' => 'fa-envelope', 'change' => 'fa-arrows-rotate'][$note->kind] ?? 'fa-pen' }}"></i></span>
                                <div>
                                    <p class="gl-small gl-muted">{{ $note->author?->name ?? 'Someone' }} &middot; {{ $london($note->created_at) }}</p>
                                    @if ($note->subject)<strong>{{ $note->subject }}</strong>@endif
                                    <div class="bs-note-body">{!! nl2br(e($note->body)) !!}</div>
                                </div>
                            </li>
                        @endforeach
                        <li>
                            <span class="bs-dot" aria-hidden="true"><i class="fas fa-inbox"></i></span>
                            <div><p class="gl-small gl-muted">{{ $london($referral->created_at) }}</p>Referral received from the referral form.</div>
                        </li>
                    </ol>
                </section>
            </div>

            <aside class="bs-side">
                <section class="gl-card gl-card--deep gl-reveal" style="--i:2" aria-labelledby="track-h">
                    <span class="gl-eyebrow">Where it is</span>
                    <h2 id="track-h" style="margin:6px 0 14px">Follow-up</h2>
                    <form method="POST" action="{{ route('admin.referrals.update', $referral) }}" class="bs-form bs-form--deep">
                        @csrf
                        @method('PATCH')
                        <label>Stage
                            <select name="status">
                                @foreach (\App\Models\Referral::STATUSES as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $referral->status) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Following it up
                            <select name="assigned_to">
                                <option value="">Nobody yet</option>
                                @foreach ($staff as $s)
                                    <option value="{{ $s->id }}" @selected((string) old('assigned_to', $referral->assigned_to) === (string) $s->id)>{{ $s->name }} ({{ $s->role }})</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Next step
                            <textarea name="next_step" rows="2" placeholder="e.g. Call Tuesday afternoon">{{ old('next_step', $referral->next_step) }}</textarea>
                        </label>
                        <label>Follow up on
                            <input type="date" name="follow_up_on" value="{{ old('follow_up_on', $referral->follow_up_on?->toDateString()) }}">
                        </label>
                        <label>If closing, why
                            <select name="outcome">
                                <option value="">Choose a reason</option>
                                @foreach (\App\Models\Referral::OUTCOMES as $value => $label)
                                    <option value="{{ $value }}" @selected(old('outcome', $referral->outcome) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button class="gl-btn" type="submit">Save</button>
                        <p class="gl-small gl-muted" style="margin:0">Every change is recorded in the history.</p>
                    </form>
                </section>

                @if (in_array($referral->status, ['closed', 'enrolled']) && ! $referral->details_removed_at && ($referral->referred_contact || $referral->context))
                    <section class="gl-card gl-reveal" style="--i:3" aria-labelledby="gdpr-h">
                        <h2 id="gdpr-h" class="dx-h3" style="font-size:1rem">Personal details</h2>
                        <p class="gl-small gl-muted">Now this referral is {{ strtolower($referral->statusLabel()) }}, you can remove {{ $referral->referred_first_name }}'s contact details and the notes about them. The stage, dates and reason stay.</p>
                        <form method="POST" action="{{ route('admin.referrals.remove-details', $referral) }}" onsubmit="return confirm('Remove {{ addslashes($referral->referred_first_name) }}\'s contact details and the referral notes about them? This cannot be undone.')">
                            @csrf
                            <button class="gl-btn gl-btn--danger" type="submit">Remove personal details</button>
                        </form>
                    </section>
                @endif
            </aside>
        </div>
    </div>
</div>

@push('styles')
<style>
    .bs-layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 18px; align-items: start; }
    .bs-main, .bs-side { display: grid; gap: 18px; min-width: 0; }
    .bs-side { position: sticky; top: 84px; }
    .bs-message { font-size: 1rem; line-height: 1.6; color: var(--gl-ink); }
    .bs-form { display: grid; gap: 12px; }
    .bs-form label { display: grid; gap: 6px; font-weight: 700; font-size: 0.85rem; color: var(--gl-ink); }
    .bs-form input:not([type=radio]), .bs-form select, .bs-form textarea, .bs-note-form textarea {
        width: 100%; border: 1px solid var(--gl-line); border-radius: 12px; padding: 10px 12px; font: inherit; font-weight: 400;
        background: rgba(255, 255, 255, 0.85); color: var(--gl-ink);
    }
    .bs-form input:focus, .bs-form select:focus, .bs-form textarea:focus, .bs-note-form textarea:focus { outline: 3px solid var(--gl-amber); outline-offset: 1px; }
    .bs-form--deep label { color: #e8f5f3; }
    .bs-form--deep input, .bs-form--deep select, .bs-form--deep textarea { background: rgba(255, 255, 255, 0.92) !important; border-color: transparent !important; }
    .rf-to { border: 0; margin: 0; padding: 0; display: grid; gap: 6px; }
    .rf-to label { display: flex !important; align-items: center; gap: 8px !important; font-weight: 400 !important; }
    .rf-facts { display: grid; gap: 8px; margin: 0; }
    .rf-facts div { display: grid; grid-template-columns: 110px 1fr; gap: 10px; }
    .rf-facts dt { font-family: 'IBM Plex Mono', monospace; font-size: 0.66rem; letter-spacing: 1.2px; text-transform: uppercase; color: var(--gl-muted); padding-top: 3px; }
    .rf-facts dd { margin: 0; color: var(--gl-ink); }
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
    .pl-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); }
    @media (max-width: 1100px) { .bs-layout { grid-template-columns: minmax(0, 1fr); } .bs-side { position: static; } }
    @media (max-width: 560px) { .bs-note-form { flex-direction: column; } .rf-facts div { grid-template-columns: 1fr; gap: 2px; } }
</style>
@endpush
@endsection
