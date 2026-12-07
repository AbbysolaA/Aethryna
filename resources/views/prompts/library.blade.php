@extends('layouts.aethryna')

@section('title', 'Prompts library: build what our speakers built | Skills Co-op')
@section('meta_description', 'Every prompt our speakers used in the live builds at The Skills Co-op Sessions, in one free library. Filter by session or speaker, fill in your details, copy and build it yourself.')
@section('og_title', 'The Skills Co-op prompts library')
@section('og_description', 'The exact prompts our speakers used on screen, free. Fill in your details, copy, and build it yourself.')

@include('admin._glass')

@php
    // Placeholders a reader fills in before copying: {like_this} or [LIKE THIS].
    $placeholderPattern = '/\{[A-Za-z][A-Za-z0-9_ ]{1,30}\}|\[[A-Z][A-Z0-9 _\/-]{2,40}\]/';
@endphp

@section('content')
<div class="gl-stage pl">
    <div class="gl-wrap">
        @if (session('prompts_unlocked'))
            <div class="gl-card gl-flash gl-reveal" role="status" style="border-left:4px solid var(--gl-green)">
                <i class="fas fa-circle-check" style="color:var(--gl-green)" aria-hidden="true"></i> Unlocked. The prompts are below, ready to copy.
            </div>
        @endif

        <header class="pl-hero gl-reveal">
            <span class="gl-eyebrow">Free to use</span>
            <h1 class="gl-title">The prompts <em>library</em></h1>
            <p class="gl-sub">Every prompt our speakers used on screen in the live builds at The Skills Co-op Sessions. Fill in your own details, copy, and build the same thing yourself. Every build used fictional or sample data only.</p>
            <div class="pl-stats">
                <span><strong>{{ $total }}</strong> prompts</span>
                <span><strong>{{ $sessions->count() }}</strong> {{ $sessions->count() === 1 ? 'session' : 'sessions' }}</span>
                <span><strong>{{ $speakers->count() }}</strong> {{ $speakers->count() === 1 ? 'speaker' : 'speakers' }}</span>
            </div>
        </header>

        <div class="gl-card pl-tools gl-reveal" style="--i:1" data-pl-tools hidden>
            <label for="pl-search" class="pl-sr">Search the prompts</label>
            <div class="pl-search"><i class="fas fa-magnifying-glass" aria-hidden="true"></i><input id="pl-search" type="search" placeholder="Search prompts, e.g. certificate, dashboard, CV" autocomplete="off"></div>
            <div class="gl-chips" role="group" aria-label="Filter by session">
                <button type="button" class="gl-chipbtn" aria-pressed="true" data-filter-session="">All sessions</button>
                @foreach ($sessions as $s)
                    <button type="button" class="gl-chipbtn" aria-pressed="false" data-filter-session="{{ $s->slug }}">{{ $s->tagline }}</button>
                @endforeach
            </div>
            @if ($speakers->count() > 1)
                <div class="gl-chips" role="group" aria-label="Filter by speaker">
                    <button type="button" class="gl-chipbtn" aria-pressed="true" data-filter-speaker="">All speakers</button>
                    @foreach ($speakers as $sp)
                        <button type="button" class="gl-chipbtn" aria-pressed="false" data-filter-speaker="{{ $sp->id }}">{{ $sp->name }}</button>
                    @endforeach
                </div>
            @endif
            <p class="gl-small gl-muted pl-count" aria-live="polite"></p>
        </div>

        @forelse ($sessions as $session)
            @php($open = in_array($session->id, $unlocked, true))
            <section class="pl-session gl-section" id="{{ $session->slug }}" data-session="{{ $session->slug }}" aria-labelledby="h-{{ $session->slug }}">
                <div class="pl-session-head gl-reveal">
                    <div>
                        <span class="gl-eyebrow">{{ $session->event_date?->format('j F Y') }}</span>
                        <h2 id="h-{{ $session->slug }}">{{ $session->tagline }}</h2>
                    </div>
                    <a href="{{ $session->url() }}" class="gl-btn gl-btn--ghost">{{ $session->recording_url ? 'Watch the build' : 'About the session' }} &rarr;</a>
                </div>

                @unless ($open)
                    <div class="gl-card gl-card--deep pl-unlock gl-reveal">
                        <div>
                            <h3><i class="fas fa-lock" aria-hidden="true"></i> {{ $session->prompts->count() }} {{ $session->prompts->count() === 1 ? 'prompt' : 'prompts' }} from this session</h3>
                            <p class="gl-sub">Tell us who you are and they appear here straight away. Nothing to wait for in your inbox.</p>
                        </div>
                        <form method="POST" action="{{ route('sessions.prompts.unlock', $session) }}" class="pl-form">
                            @csrf
                            <input type="hidden" name="return" value="library">
                            <div class="pl-trap" aria-hidden="true"><label>Reference <input name="pr_reference" type="text" tabindex="-1" autocomplete="off"></label></div>
                            <label class="pl-sr" for="name-{{ $session->slug }}">Your name</label>
                            <input id="name-{{ $session->slug }}" name="name" required placeholder="Your name" autocomplete="name">
                            <label class="pl-sr" for="email-{{ $session->slug }}">Email address</label>
                            <input id="email-{{ $session->slug }}" name="email" type="email" required placeholder="you@example.com" autocomplete="email">
                            <label class="pl-check"><input type="checkbox" name="keep_posted" value="1"> Keep me posted about future sessions. Unsubscribe any time.</label>
                            <button class="gl-btn" type="submit"><i class="fas fa-unlock" aria-hidden="true"></i> Show me the prompts</button>
                        </form>
                    </div>
                @endunless

                <div class="gl-grid gl-grid-2 pl-grid">
                    @foreach ($session->prompts as $prompt)
                        @php($vars = $open ? array_values(array_unique(preg_match_all($placeholderPattern, $prompt->body, $m) ? $m[0] : [])) : [])
                        <article class="gl-card pl-card gl-reveal" style="--i:{{ min($loop->index, 6) }}"
                                 data-speaker="{{ $prompt->panel_speaker_id }}"
                                 data-text="{{ mb_strtolower($prompt->title.' '.$prompt->note.' '.($prompt->speaker?->name)) }}">
                            <header class="pl-card-head">
                                <div>
                                    <h3>{{ $prompt->title }}</h3>
                                    @if ($prompt->speaker)
                                        <p class="pl-by"><img src="{{ $prompt->speaker->photoUrl() }}" alt="" width="22" height="22" loading="lazy"> {{ $prompt->speaker->name }}</p>
                                    @endif
                                </div>
                                @if ($open)
                                    <button type="button" class="gl-btn pl-copy" data-copy="pl-body-{{ $prompt->id }}"><i class="far fa-copy" aria-hidden="true"></i> <span>Copy</span></button>
                                @else
                                    <span class="gl-chip is-plain"><i class="fas fa-lock" aria-hidden="true"></i> Locked</span>
                                @endif
                            </header>

                            @if ($prompt->note)
                                <p class="pl-note">{{ $prompt->note }}</p>
                            @endif

                            @if ($open)
                                @if ($vars)
                                    <fieldset class="pl-vars" data-for="pl-body-{{ $prompt->id }}">
                                        <legend class="gl-small">Fill in before copying</legend>
                                        @foreach ($vars as $var)
                                            <label>
                                                <span class="gl-small gl-muted">{{ trim($var, '{}[]') }}</span>
                                                <input type="text" data-var="{{ $var }}" placeholder="{{ $var }}" autocomplete="off">
                                            </label>
                                        @endforeach
                                    </fieldset>
                                @endif
                                <pre id="pl-body-{{ $prompt->id }}" class="pl-body" tabindex="0">{{ $prompt->body }}</pre>
                                @if (mb_strlen($prompt->body) > 900)
                                    <button type="button" class="pl-more" data-more="pl-body-{{ $prompt->id }}" aria-expanded="false">Show the whole prompt</button>
                                @endif
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="gl-card gl-empty">The first prompts go up after our next live build.</div>
        @endforelse

        <p class="gl-empty pl-none" hidden>No prompts match that. Try another word or filter.</p>
    </div>
</div>

@push('styles')
<style>
    .pl { margin-top: -80px; padding-top: 110px; }
    .pl-hero { max-width: 760px; margin-bottom: 22px; }
    .pl-stats { display: flex; gap: 18px; flex-wrap: wrap; margin-top: 16px; color: var(--gl-muted); }
    .pl-stats strong { font-family: 'Outfit', sans-serif; font-size: 1.4rem; color: var(--gl-ink); margin-right: 4px; }
    .pl-tools { display: grid; gap: 12px; }
    .pl-search { display: flex; align-items: center; gap: 10px; padding: 10px 16px; border-radius: 100px; background: rgba(255, 255, 255, 0.75); border: 1px solid var(--gl-line); }
    .pl-search i { color: var(--gl-teal); }
    .pl-search input { flex: 1; border: 0; background: transparent; outline: none; font-size: 1rem; min-width: 0; }
    .pl-search:focus-within { outline: 3px solid var(--gl-amber); outline-offset: 2px; }
    .pl-count { margin: 0; }
    .pl-session-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin: 20px 4px 14px; }
    .pl-session-head h2 { font-family: 'Outfit', sans-serif; font-size: 1.5rem; font-weight: 600; color: var(--gl-ink); margin: 4px 0 0; }
    .pl-unlock { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.2fr); gap: 20px; align-items: center; margin-bottom: 18px; }
    .pl-unlock h3 { font-size: 1.15rem; }
    .pl-form { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .pl-form input[name="name"], .pl-form input[name="email"] { border-radius: 100px; border: 1px solid rgba(255, 255, 255, 0.3); background: rgba(255, 255, 255, 0.12); color: #fff; padding: 10px 16px; font-size: 0.95rem; min-width: 0; }
    .pl-form input::placeholder { color: rgba(255, 255, 255, 0.6); }
    .pl-form input:focus { outline: 3px solid var(--gl-amber); outline-offset: 2px; }
    .pl-check { grid-column: 1 / -1; display: flex; gap: 8px; align-items: flex-start; font-size: 0.85rem; color: rgba(232, 245, 243, 0.85); }
    .pl-form .gl-btn { grid-column: 1 / -1; justify-self: start; }
    .pl-trap { position: absolute; left: -9999px; }
    .pl-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); }
    .pl-card { display: flex; flex-direction: column; gap: 12px; }
    .pl-card-head { display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; }
    .pl-card-head h3 { font-size: 1.05rem; line-height: 1.3; }
    .pl-by { display: flex; align-items: center; gap: 8px; margin: 6px 0 0; font-size: 0.85rem; color: var(--gl-muted); }
    .pl-by img { width: 22px; height: 22px; border-radius: 50%; object-fit: cover; }
    .pl-copy { padding: 8px 14px; font-size: 0.85rem; flex: none; }
    .pl-note { margin: 0; padding: 10px 14px; border-radius: 12px; background: rgba(238, 157, 29, 0.12); color: var(--gl-amber-ink); font-size: 0.88rem; }
    .pl-vars { border: 1px dashed rgba(3, 139, 137, 0.35); border-radius: 14px; padding: 10px 14px 12px; margin: 0; display: grid; gap: 8px; }
    .pl-vars legend { padding: 0 6px; color: var(--gl-deep); font-weight: 700; }
    .pl-vars label { display: grid; gap: 4px; }
    .pl-vars input { border: 1px solid var(--gl-line); border-radius: 10px; padding: 8px 12px; background: rgba(255, 255, 255, 0.8); }
    .pl-vars input:focus { outline: 3px solid var(--gl-amber); outline-offset: 1px; }
    .pl-body {
        margin: 0; padding: 14px 16px; border-radius: 14px; background: rgba(5, 40, 44, 0.9); color: #e6f4f1;
        font: 0.82rem/1.55 'IBM Plex Mono', ui-monospace, monospace; white-space: pre-wrap; word-break: break-word;
        max-height: 320px; overflow: auto;
    }
    .pl-body.is-open { max-height: none; }
    .pl-body mark { background: rgba(238, 157, 29, 0.35); color: #fff; border-radius: 4px; padding: 0 2px; }
    .pl-more { align-self: flex-start; border: 0; background: none; color: var(--gl-deep); font-weight: 700; cursor: pointer; padding: 0; }
    @media (max-width: 760px) {
        .pl-unlock { grid-template-columns: minmax(0, 1fr); }
        .pl-form { grid-template-columns: minmax(0, 1fr); }
    }
</style>
@endpush

@push('scripts')
<script>
(function () {
    var tools = document.querySelector('[data-pl-tools]');
    if (!tools) return;
    tools.hidden = false;

    var search = document.getElementById('pl-search');
    var cards = Array.prototype.slice.call(document.querySelectorAll('.pl-card'));
    var sections = Array.prototype.slice.call(document.querySelectorAll('.pl-session'));
    var count = tools.querySelector('.pl-count');
    var none = document.querySelector('.pl-none');
    var state = { session: '', speaker: '' };

    function apply() {
        var q = search.value.trim().toLowerCase();
        var shown = 0;
        sections.forEach(function (sec) {
            var inSession = !state.session || sec.dataset.session === state.session;
            var visibleHere = 0;
            sec.querySelectorAll('.pl-card').forEach(function (card) {
                var ok = inSession
                    && (!state.speaker || card.dataset.speaker === state.speaker)
                    && (!q || card.dataset.text.indexOf(q) !== -1 || (card.querySelector('.pl-body') || { textContent: '' }).textContent.toLowerCase().indexOf(q) !== -1);
                card.hidden = !ok;
                if (ok) visibleHere++;
            });
            sec.hidden = visibleHere === 0;
            shown += visibleHere;
        });
        count.textContent = shown === cards.length ? '' : 'Showing ' + shown + ' of ' + cards.length + ' prompts';
        none.hidden = shown !== 0;
    }

    function chips(attr, key) {
        var group = tools.querySelectorAll('[' + attr + ']');
        group.forEach(function (b) {
            b.addEventListener('click', function () {
                group.forEach(function (o) { o.setAttribute('aria-pressed', o === b ? 'true' : 'false'); });
                state[key] = b.getAttribute(attr);
                apply();
            });
        });
    }
    chips('data-filter-session', 'session');
    chips('data-filter-speaker', 'speaker');
    search.addEventListener('input', apply);

    // Placeholders: typing a value fills it into the prompt, highlighted.
    document.querySelectorAll('.pl-vars').forEach(function (set) {
        var pre = document.getElementById(set.dataset.for);
        var original = pre.textContent;
        var inputs = set.querySelectorAll('[data-var]');
        function esc(s) { return s.replace(/[&<>]/g, function (c) { return ({'&':'&amp;','<':'&lt;','>':'&gt;'})[c]; }); }
        function fill() {
            var html = esc(original);
            inputs.forEach(function (input) {
                if (!input.value) return;
                html = html.split(esc(input.dataset.var)).join('<mark>' + esc(input.value) + '</mark>');
            });
            pre.innerHTML = html;
        }
        inputs.forEach(function (input) { input.addEventListener('input', fill); });
    });

    document.querySelectorAll('[data-more]').forEach(function (b) {
        b.addEventListener('click', function () {
            var pre = document.getElementById(b.dataset.more);
            var open = pre.classList.toggle('is-open');
            b.setAttribute('aria-expanded', open ? 'true' : 'false');
            b.textContent = open ? 'Show less' : 'Show the whole prompt';
        });
    });

    document.querySelectorAll('.pl-copy').forEach(function (button) {
        button.addEventListener('click', function () {
            var text = document.getElementById(button.dataset.copy).textContent;
            var label = button.querySelector('span');
            var done = function () { label.textContent = 'Copied'; setTimeout(function () { label.textContent = 'Copy'; }, 2000); };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done);
            } else {
                var area = document.createElement('textarea');
                area.value = text; document.body.appendChild(area); area.select(); document.execCommand('copy'); area.remove(); done();
            }
        });
    });
})();
</script>
@endpush
@endsection
