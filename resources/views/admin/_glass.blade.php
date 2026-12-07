{{--
    The admin's glass layer: frosted cards over a slow-moving colour field,
    with motion that eases things into place.

    Adopted from the dashboards Abisola liked, on three conditions that make it
    work for a charity admin rather than a showreel:

      1. Light glass, not dark. Text sits on cards that are at least 62%
         white, so body copy keeps its contrast; the colour lives in the
         background field and in one deep teal card per screen.
      2. Brand colours only: the site's teal, deep teal and amber, with a
         lilac haze borrowed from the references to keep the field soft.
      3. Motion is decoration, never information. Everything renders in its
         final state without JavaScript, and anyone who has asked their
         device for reduced motion gets no movement at all. Browsers without
         backdrop-filter, and anyone asking for more contrast, get solid
         cards.

    Plain CSS rather than Tailwind classes: the Tailwind build is compiled
    and committed, so classes it has not seen would not exist on the server.
    Every class is prefixed gl- so nothing here can restyle the public site.

    Included once from admin._nav, so every admin screen can use it; screens
    opt in by wrapping their content in .gl-stage.
--}}
@once
@push('styles')
<style>
    :root {
        --gl-teal: #038b89;
        --gl-deep: #055860;
        --gl-ink: #15302f;
        --gl-text: #2c4644;
        --gl-muted: #557070;
        --gl-amber: #ee9d1d;
        --gl-amber-ink: #6b4100;
        --gl-red: #b4232c;
        --gl-green: #18794e;
        --gl-line: rgba(5, 88, 96, 0.12);
        --gl-glass: rgba(255, 255, 255, 0.62);
        --gl-glass-strong: rgba(255, 255, 255, 0.8);
        --gl-radius: 22px;
        --gl-ease: cubic-bezier(.2, .7, .2, 1);
        --gl-shadow: 0 1px 0 rgba(255, 255, 255, 0.85) inset,
                     0 20px 44px -22px rgba(5, 88, 96, 0.35);
    }

    /* The colour field. Fixed to the stage, drifting slowly. */
    .gl-stage {
        position: relative;
        isolation: isolate;
        margin-bottom: -80px; /* run under the layout's bottom padding */
        padding: 36px 0 96px;
        color: var(--gl-text);
        font-family: 'Karla', system-ui, sans-serif;
        overflow: hidden;
    }
    .gl-stage::before {
        content: '';
        position: absolute;
        inset: -20%;
        z-index: -1;
        background:
            radial-gradient(38% 34% at 12% 18%, rgba(3, 139, 137, 0.30), transparent 70%),
            radial-gradient(32% 30% at 88% 12%, rgba(167, 155, 255, 0.28), transparent 70%),
            radial-gradient(40% 36% at 78% 78%, rgba(238, 157, 29, 0.20), transparent 70%),
            radial-gradient(36% 40% at 20% 86%, rgba(120, 214, 200, 0.30), transparent 70%),
            linear-gradient(160deg, #eef7f5 0%, #f4f2fb 55%, #fbf6ee 100%);
        animation: gl-drift 38s ease-in-out infinite alternate;
    }
    @keyframes gl-drift {
        from { transform: translate3d(-2%, -1%, 0) scale(1); }
        to   { transform: translate3d(2%, 2%, 0) scale(1.06); }
    }

    .gl-wrap { max-width: 1180px; margin: 0 auto; padding: 0 20px; }

    /* Page heading: mono eyebrow, display title with an italic accent. */
    .gl-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px 24px; margin-bottom: 26px; }
    .gl-eyebrow {
        font-family: 'IBM Plex Mono', ui-monospace, monospace;
        font-size: 0.68rem; font-weight: 600; letter-spacing: 1.6px; text-transform: uppercase;
        color: var(--gl-teal);
    }
    .gl-title {
        font-family: 'Outfit', system-ui, sans-serif;
        font-size: clamp(1.9rem, 3.6vw, 2.8rem); font-weight: 600; line-height: 1.05;
        letter-spacing: -0.02em; color: var(--gl-ink); margin: 6px 0 0;
    }
    .gl-title em, .gl-accent {
        font-family: Georgia, 'Times New Roman', serif; font-style: italic; font-weight: 400;
        color: var(--gl-teal);
    }
    .gl-sub { margin: 8px 0 0; color: var(--gl-muted); max-width: 62ch; }

    /* Cards. */
    .gl-card {
        position: relative;
        background: var(--gl-glass);
        -webkit-backdrop-filter: blur(18px) saturate(150%);
        backdrop-filter: blur(18px) saturate(150%);
        border: 1px solid rgba(255, 255, 255, 0.75);
        border-radius: var(--gl-radius);
        box-shadow: var(--gl-shadow);
        padding: 22px;
        transition: transform .35s var(--gl-ease), box-shadow .35s var(--gl-ease);
    }
    a.gl-card, .gl-card.is-lift { color: inherit; text-decoration: none; }
    a.gl-card:hover, .gl-card.is-lift:hover {
        transform: translateY(-3px);
        box-shadow: 0 1px 0 rgba(255, 255, 255, 0.9) inset, 0 28px 54px -24px rgba(5, 88, 96, 0.45);
    }
    a.gl-card:focus-visible, .gl-btn:focus-visible, .gl-chipbtn:focus-visible {
        outline: 3px solid var(--gl-amber); outline-offset: 3px;
    }
    /* The one dark card per screen: deep teal glass with a soft sheen. */
    .gl-card--deep {
        background:
            radial-gradient(120% 140% at 100% 0%, rgba(120, 214, 200, 0.35), transparent 55%),
            linear-gradient(135deg, rgba(5, 88, 96, 0.94), rgba(3, 60, 66, 0.96));
        border-color: rgba(255, 255, 255, 0.16);
        color: #e8f5f3;
    }
    .gl-card--deep .gl-eyebrow { color: #9fe3d9; }
    .gl-card--deep .gl-muted, .gl-card--deep .gl-sub { color: rgba(232, 245, 243, 0.78); }
    .gl-card h2, .gl-card h3 {
        font-family: 'Outfit', system-ui, sans-serif; font-weight: 600; color: var(--gl-ink);
        margin: 0; font-size: 1.08rem; letter-spacing: -0.01em;
    }
    .gl-card--deep h2, .gl-card--deep h3 { color: #fff; }
    .gl-card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
    .gl-muted { color: var(--gl-muted); }
    .gl-small { font-size: 0.85rem; }

    @supports not ((backdrop-filter: blur(1px)) or (-webkit-backdrop-filter: blur(1px))) {
        .gl-card:not(.gl-card--deep) { background: rgba(255, 255, 255, 0.94); }
    }
    @media (prefers-contrast: more) {
        .gl-card:not(.gl-card--deep) { background: #fff; border-color: var(--gl-deep); }
        .gl-muted, .gl-sub { color: var(--gl-text); }
    }

    /* Layout helpers. */
    .gl-grid { display: grid; gap: 18px; }
    .gl-grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .gl-grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .gl-grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .gl-span-2 { grid-column: span 2; }
    .gl-section { margin-top: 18px; }
    @media (max-width: 980px) {
        .gl-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .gl-grid-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
        .gl-grid-4, .gl-grid-3, .gl-grid-2 { grid-template-columns: minmax(0, 1fr); }
        .gl-span-2 { grid-column: auto; }
        .gl-card { padding: 18px; border-radius: 18px; }
    }

    /* KPI tiles. */
    .gl-kpi-label { font-size: 0.82rem; font-weight: 600; color: var(--gl-muted); display: flex; align-items: center; gap: 8px; }
    .gl-kpi-icon {
        width: 30px; height: 30px; border-radius: 10px; display: grid; place-items: center;
        background: rgba(3, 139, 137, 0.12); color: var(--gl-teal); font-size: 0.85rem;
    }
    .gl-kpi-value {
        font-family: 'Outfit', system-ui, sans-serif; font-size: 2.2rem; font-weight: 600;
        letter-spacing: -0.03em; color: var(--gl-ink); line-height: 1.1; margin-top: 10px;
        font-variant-numeric: tabular-nums;
    }
    .gl-card--deep .gl-kpi-value { color: #fff; }
    .gl-kpi-foot { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: 8px; }
    .gl-delta { font-size: 0.78rem; font-weight: 700; padding: 3px 9px; border-radius: 100px; white-space: nowrap; }
    .gl-delta.is-up { background: rgba(24, 121, 78, 0.12); color: var(--gl-green); }
    .gl-delta.is-down { background: rgba(180, 35, 44, 0.10); color: var(--gl-red); }
    .gl-delta.is-flat { background: rgba(85, 112, 112, 0.12); color: var(--gl-muted); }
    .gl-spark { width: 96px; height: 30px; overflow: visible; }
    .gl-spark path.line { fill: none; stroke: var(--gl-teal); stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
    .gl-spark path.area { fill: rgba(3, 139, 137, 0.12); stroke: none; }

    /* Chips and buttons. */
    .gl-chip {
        display: inline-flex; align-items: center; gap: 6px; font-size: 0.74rem; font-weight: 700;
        padding: 4px 10px; border-radius: 100px; white-space: nowrap;
        background: rgba(85, 112, 112, 0.12); color: var(--gl-text);
    }
    .gl-chip::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; opacity: .8; }
    .gl-chip.is-plain::before { display: none; }
    .gl-chip.is-ok { background: rgba(24, 121, 78, 0.12); color: var(--gl-green); }
    .gl-chip.is-warn { background: rgba(238, 157, 29, 0.18); color: var(--gl-amber-ink); }
    .gl-chip.is-bad { background: rgba(180, 35, 44, 0.10); color: var(--gl-red); }
    .gl-chip.is-info { background: rgba(3, 139, 137, 0.12); color: var(--gl-deep); }
    .gl-chips { display: flex; flex-wrap: wrap; gap: 6px; }

    .gl-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 8px;
        padding: 10px 18px; border-radius: 100px; border: 1px solid transparent;
        font-weight: 700; font-size: 0.9rem; text-decoration: none; cursor: pointer;
        background: var(--gl-amber); color: #1d2b2a;
        transition: transform .2s var(--gl-ease), box-shadow .2s var(--gl-ease), background .2s;
        box-shadow: 0 10px 22px -12px rgba(238, 157, 29, 0.9);
    }
    .gl-btn:hover { transform: translateY(-1px); }
    .gl-btn:disabled, .gl-btn[aria-disabled="true"] { opacity: .5; cursor: not-allowed; transform: none; }
    .gl-btn--ghost { background: rgba(255, 255, 255, 0.55); border-color: var(--gl-line); color: var(--gl-deep); box-shadow: none; }
    .gl-btn--ghost:hover { background: #fff; }
    .gl-card--deep .gl-btn--ghost { background: rgba(255, 255, 255, 0.12); border-color: rgba(255, 255, 255, 0.3); color: #fff; }
    .gl-card--deep .gl-btn--ghost:hover { background: rgba(255, 255, 255, 0.22); }
    .gl-btn--deep { background: var(--gl-deep); color: #fff; box-shadow: 0 10px 22px -12px rgba(5, 88, 96, 0.9); }
    .gl-btn--danger { background: transparent; border-color: rgba(180, 35, 44, 0.35); color: var(--gl-red); box-shadow: none; }

    /* Filter chips you can press (channels, categories). */
    .gl-chipbtn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 100px;
        border: 1px solid var(--gl-line); background: rgba(255, 255, 255, 0.5); color: var(--gl-deep);
        font-weight: 600; font-size: 0.85rem; text-decoration: none; cursor: pointer;
        transition: background .2s, color .2s;
    }
    .gl-chipbtn:hover { background: #fff; }
    .gl-chipbtn.is-on, .gl-chipbtn[aria-pressed="true"] { background: var(--gl-deep); color: #fff; border-color: var(--gl-deep); }
    .gl-chipbtn .gl-count { font-size: 0.72rem; opacity: .75; }

    /* Progress bars. Width is set inline; the fill grows in on load. */
    .gl-bar { height: 8px; border-radius: 100px; background: rgba(5, 88, 96, 0.10); overflow: hidden; }
    .gl-bar > span {
        display: block; height: 100%; border-radius: inherit;
        background: linear-gradient(90deg, var(--gl-teal), #5cc8b9);
        transform-origin: left; animation: gl-grow 1s var(--gl-ease) both;
    }
    .gl-bar.is-amber > span { background: linear-gradient(90deg, #d98a10, var(--gl-amber)); }
    @keyframes gl-grow { from { transform: scaleX(0); } }

    /* Lists inside cards. */
    .gl-list { list-style: none; margin: 0; padding: 0; }
    .gl-list > li { display: flex; align-items: center; gap: 12px; padding: 11px 0; border-top: 1px solid var(--gl-line); }
    .gl-list > li:first-child { border-top: 0; padding-top: 2px; }
    .gl-list a { color: var(--gl-deep); font-weight: 700; text-decoration: none; }
    .gl-list a:hover { text-decoration: underline; }
    .gl-dot { width: 10px; height: 10px; border-radius: 50%; flex: none; }
    .gl-dot.is-bad { background: var(--gl-red); box-shadow: 0 0 0 4px rgba(180, 35, 44, 0.14); }
    .gl-dot.is-warn { background: var(--gl-amber); box-shadow: 0 0 0 4px rgba(238, 157, 29, 0.2); }
    .gl-dot.is-info { background: var(--gl-teal); box-shadow: 0 0 0 4px rgba(3, 139, 137, 0.16); }

    /* Tables on glass. */
    .gl-table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
    .gl-table th {
        text-align: left; font-family: 'IBM Plex Mono', ui-monospace, monospace; font-size: 0.64rem;
        letter-spacing: 1.2px; text-transform: uppercase; color: var(--gl-muted); font-weight: 600;
        padding: 0 10px 10px; border-bottom: 1px solid var(--gl-line);
    }
    .gl-table td { padding: 11px 10px; border-bottom: 1px solid var(--gl-line); vertical-align: top; }
    .gl-table tr:last-child td { border-bottom: 0; }
    .gl-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }

    .gl-empty { text-align: center; padding: 28px 12px; color: var(--gl-muted); }
    .gl-flash { margin-bottom: 18px; }

    /* Motion: a staggered rise on load. --i sets each element's place in
       the queue. Final state is the default, so without the animation
       (no support, reduced motion) everything is simply there. */
    .gl-reveal { animation: gl-rise .7s var(--gl-ease) both; animation-delay: calc(var(--i, 0) * 70ms); }
    @keyframes gl-rise {
        from { opacity: 0; transform: translateY(14px) scale(.985); filter: blur(4px); }
    }
    .gl-spark path.line { stroke-dasharray: 400; animation: gl-draw 1.4s var(--gl-ease) both .3s; }
    @keyframes gl-draw { from { stroke-dashoffset: 400; } to { stroke-dashoffset: 0; } }
    .gl-pulse { animation: gl-pulse 2.2s ease-in-out infinite; }
    @keyframes gl-pulse { 50% { opacity: .45; } }

    @media (prefers-reduced-motion: reduce) {
        .gl-stage::before, .gl-reveal, .gl-bar > span, .gl-spark path.line, .gl-pulse { animation: none !important; }
        .gl-card, .gl-btn { transition: none !important; }
        a.gl-card:hover, .gl-card.is-lift:hover, .gl-btn:hover { transform: none; }
    }
</style>
@endpush

@push('scripts')
<script>
    /*
     * Count-up for numbers marked data-gl-count. The final figure is already
     * in the markup, so this only animates towards what is there; with
     * reduced motion, or no JavaScript, the number simply shows.
     */
    (function () {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        document.querySelectorAll('[data-gl-count]').forEach(function (el) {
            var target = parseFloat(el.getAttribute('data-gl-count'));
            if (!isFinite(target) || target <= 0) return;
            var decimals = (String(target).split('.')[1] || '').length;
            var suffix = el.getAttribute('data-gl-suffix') || '';
            var start = null, duration = 900;
            function frame(t) {
                if (start === null) start = t;
                var p = Math.min(1, (t - start) / duration);
                var eased = 1 - Math.pow(1 - p, 3);
                el.textContent = (target * eased).toLocaleString('en-GB', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }) + suffix;
                if (p < 1) requestAnimationFrame(frame);
            }
            requestAnimationFrame(frame);
        });
    })();
</script>
@endpush
@endonce
