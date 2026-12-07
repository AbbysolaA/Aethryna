{{-- The app shell's styles. Pushed from admin._nav, which every admin
     screen includes while its content renders, i.e. before the layout writes
     the page head. --}}
@once
@push('styles')
<style>
    body.as-body { background: #eef5f3; }
    body.as-body::before {
        content: ''; position: fixed; inset: -10%; z-index: -1; pointer-events: none;
        background:
            radial-gradient(34% 30% at 18% 12%, rgba(3, 139, 137, 0.26), transparent 70%),
            radial-gradient(30% 28% at 86% 10%, rgba(167, 155, 255, 0.26), transparent 70%),
            radial-gradient(38% 34% at 80% 82%, rgba(238, 157, 29, 0.18), transparent 70%),
            radial-gradient(34% 38% at 26% 88%, rgba(120, 214, 200, 0.26), transparent 70%),
            linear-gradient(160deg, #eef7f5 0%, #f4f2fb 55%, #fbf6ee 100%);
        animation: gl-drift 40s ease-in-out infinite alternate;
    }
    /* Pages built on the glass stage already sit on this field. */
    .as-content .gl-stage { margin: 0; padding: 0 0 48px; overflow: visible; }
    .as-content .gl-stage::before { display: none; }
    .as-content .gl-wrap { max-width: 1280px; padding: 0; }
    /* Older pages were laid out under the public site's fixed header, with
       a deep top padding and their own page-coloured band. In the shell the
       top bar is already there, so their outer section sits on the colour
       field with ordinary spacing, and their own white cards float on it. */
    .as-content > section[class$="-wrap"], .as-content > section.vl-engagement {
        padding-top: 4px !important; padding-bottom: 32px !important;
        background: transparent !important; min-height: 0 !important;
    }
    /* Older pages were laid out for the public site; give them room. */
    .as-content > .ath-container, .as-content .ath-container { max-width: 1280px; }

    .as-app { --as-w: 256px; display: grid; grid-template-columns: var(--as-w) minmax(0, 1fr); min-height: 100vh; transition: grid-template-columns .35s var(--gl-ease); }
    .as-app.is-collapsed { --as-w: 80px; }

    .as-side {
        position: sticky; top: 0; height: 100vh; display: flex; flex-direction: column; gap: 6px;
        padding: 14px 12px; color: #dff3ef; overflow: hidden;
        background:
            radial-gradient(120% 60% at 0% 0%, rgba(120, 214, 200, 0.22), transparent 60%),
            linear-gradient(180deg, rgba(5, 88, 96, 0.96), rgba(3, 52, 58, 0.98));
        border-right: 1px solid rgba(255, 255, 255, 0.08);
        box-shadow: 12px 0 40px -28px rgba(3, 52, 58, 0.8);
        z-index: 40;
    }
    .as-brand { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 4px 4px 12px; }
    .as-brand-link { display: flex; align-items: center; gap: 10px; color: #fff; text-decoration: none; min-width: 0; }
    .as-logo { width: 38px; height: 38px; border-radius: 12px; display: grid; place-items: center; background: rgba(255, 255, 255, 0.12); flex: none; }
    .as-logo img { width: 26px; height: 26px; }
    .as-brand-text { display: flex; flex-direction: column; line-height: 1.1; white-space: nowrap; }
    .as-brand-text strong { font-family: 'Outfit', sans-serif; font-weight: 600; font-size: 1.02rem; }
    .as-brand-text small { font-family: 'IBM Plex Mono', monospace; font-size: 0.6rem; letter-spacing: 1.4px; text-transform: uppercase; color: #9fe3d9; }
    .as-collapse { width: 30px; height: 30px; border-radius: 10px; border: 0; background: rgba(255, 255, 255, 0.08); color: #cfe9e4; cursor: pointer; flex: none; }
    .as-collapse:hover { background: rgba(255, 255, 255, 0.16); }

    .as-nav { flex: 1; overflow-y: auto; overflow-x: hidden; scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.2) transparent; margin: 0 -4px; padding: 0 4px; }
    .as-group { margin-top: 14px; }
    .as-group-label { display: block; padding: 0 12px 6px; font-family: 'IBM Plex Mono', monospace; font-size: 0.6rem; letter-spacing: 1.5px; text-transform: uppercase; color: rgba(223, 243, 239, 0.55); white-space: nowrap; }
    .as-link {
        position: relative; display: flex; align-items: center; gap: 12px; padding: 9px 12px; margin: 1px 0;
        border-radius: 12px; color: #dff3ef; text-decoration: none; font-weight: 600; font-size: 0.9rem; white-space: nowrap;
        transition: background .2s, color .2s;
    }
    .as-link i { width: 18px; text-align: center; font-size: 0.92rem; flex: none; opacity: .9; }
    .as-link:hover { background: rgba(255, 255, 255, 0.08); color: #fff; }
    .as-link.is-current { background: rgba(255, 255, 255, 0.95); color: var(--gl-deep); box-shadow: 0 10px 22px -14px rgba(0, 0, 0, 0.6); }
    .as-link.is-current i { color: var(--gl-teal); opacity: 1; }
    .as-link:focus-visible, .as-collapse:focus-visible, .as-search:focus-visible { outline: 3px solid var(--gl-amber); outline-offset: 2px; }
    .as-badge { margin-left: auto; min-width: 20px; height: 20px; padding: 0 6px; border-radius: 100px; display: grid; place-items: center; background: #e5484d; color: #fff; font-size: 0.7rem; font-weight: 700; }

    .as-side-foot { border-top: 1px solid rgba(255, 255, 255, 0.1); padding-top: 10px; }
    .as-me { display: flex; align-items: center; gap: 10px; padding: 8px 6px 2px; }
    .as-avatar { width: 36px; height: 36px; border-radius: 12px; display: grid; place-items: center; flex: none; background: linear-gradient(135deg, #9fe3d9, #f6d79b); color: var(--gl-deep); font: 700 0.8rem 'Outfit', sans-serif; }
    .as-me-text { display: flex; flex-direction: column; min-width: 0; line-height: 1.2; }
    .as-me-text strong { font-size: 0.85rem; color: #fff; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .as-me-text small { font-size: 0.72rem; color: rgba(223, 243, 239, 0.6); }
    .as-me form { margin-left: auto; }
    .as-signout { border: 0; background: none; color: rgba(223, 243, 239, 0.7); cursor: pointer; padding: 6px; border-radius: 8px; }
    .as-signout:hover { color: #fff; background: rgba(255, 255, 255, 0.1); }

    /* Collapsed: icons only, names as tooltips. */
    .as-app.is-collapsed .as-label { display: none; }
    .as-app.is-collapsed .as-brand { flex-direction: column; }
    .as-app.is-collapsed .as-collapse i { transform: rotate(180deg); }
    .as-app.is-collapsed .as-link { justify-content: center; padding: 11px 0; }
    .as-app.is-collapsed .as-group { margin-top: 8px; padding-top: 8px; border-top: 1px solid rgba(255, 255, 255, 0.07); }
    .as-app.is-collapsed .as-badge { position: absolute; top: 3px; right: 8px; min-width: 16px; height: 16px; font-size: 0.6rem; padding: 0 4px; }
    .as-app.is-collapsed .as-me { justify-content: center; }
    .as-app.is-collapsed .as-link:hover::after, .as-app.is-collapsed .as-link:focus-visible::after {
        content: attr(data-tip); position: fixed; left: 86px; transform: translateY(-2px);
        background: var(--gl-ink); color: #fff; padding: 6px 10px; border-radius: 8px; font-size: 0.8rem; white-space: nowrap;
        box-shadow: 0 10px 24px -10px rgba(0, 0, 0, 0.5); pointer-events: none;
    }

    .as-main { min-width: 0; display: flex; flex-direction: column; }
    .as-top {
        position: sticky; top: 0; z-index: 30; display: flex; align-items: center; gap: 14px;
        padding: 12px 28px; background: rgba(246, 250, 249, 0.66);
        -webkit-backdrop-filter: blur(18px) saturate(150%); backdrop-filter: blur(18px) saturate(150%);
        border-bottom: 1px solid rgba(5, 88, 96, 0.08);
    }
    .as-menu { display: none; width: 38px; height: 38px; border-radius: 12px; border: 1px solid var(--gl-line); background: #fff; color: var(--gl-deep); cursor: pointer; }
    .as-crumbs { display: flex; align-items: center; gap: 8px; min-width: 0; font-size: 0.9rem; color: var(--gl-muted); white-space: nowrap; }
    .as-crumb-group { font-family: 'IBM Plex Mono', monospace; font-size: 0.66rem; letter-spacing: 1.3px; text-transform: uppercase; }
    .as-crumb-page { font-weight: 700; color: var(--gl-ink); overflow: hidden; text-overflow: ellipsis; }
    .as-search {
        margin-left: auto; display: flex; align-items: center; gap: 10px; width: min(380px, 40vw); padding: 9px 14px;
        border-radius: 100px; background: rgba(255, 255, 255, 0.85); border: 1px solid var(--gl-line);
        color: var(--gl-muted); text-decoration: none; font-size: 0.88rem; box-shadow: 0 8px 20px -16px rgba(5, 88, 96, 0.6);
    }
    .as-search i { color: var(--gl-teal); }
    .as-search span { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .as-search kbd { font-family: 'IBM Plex Mono', monospace; font-size: 0.68rem; padding: 2px 6px; border-radius: 6px; background: rgba(5, 88, 96, 0.08); }
    .as-new { position: relative; }
    .as-new > summary {
        list-style: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; padding: 9px 16px; border-radius: 100px;
        background: var(--gl-ink); color: #fff; font-weight: 700; font-size: 0.88rem; white-space: nowrap;
    }
    .as-new > summary::-webkit-details-marker { display: none; }
    .as-new > summary:focus-visible { outline: 3px solid var(--gl-amber); outline-offset: 2px; }
    .as-new-menu {
        position: absolute; right: 0; top: calc(100% + 8px); min-width: 200px; padding: 8px; border-radius: 16px;
        background: rgba(255, 255, 255, 0.92); -webkit-backdrop-filter: blur(18px); backdrop-filter: blur(18px);
        border: 1px solid rgba(255, 255, 255, 0.9); box-shadow: 0 24px 50px -24px rgba(5, 60, 66, 0.5);
        animation: gl-rise .25s var(--gl-ease);
    }
    .as-new-menu a { display: flex; gap: 10px; align-items: center; padding: 9px 10px; border-radius: 10px; color: var(--gl-ink); text-decoration: none; font-weight: 600; font-size: 0.9rem; }
    .as-new-menu a i { width: 18px; text-align: center; color: var(--gl-teal); }
    .as-new-menu a:hover { background: rgba(3, 139, 137, 0.08); }

    .as-content { padding: 26px 28px 40px; min-width: 0; }
    /* The old in-page admin bar is replaced by the shell. */
    .as-content > .ad-nav { display: none; }

    .as-scrim { position: fixed; inset: 0; background: rgba(3, 40, 44, 0.45); z-index: 35; -webkit-backdrop-filter: blur(3px); backdrop-filter: blur(3px); }

    @media (max-width: 960px) {
        .as-app, .as-app.is-collapsed { grid-template-columns: minmax(0, 1fr); }
        .as-side { position: fixed; left: 0; top: 0; width: 280px; transform: translateX(-105%); transition: transform .35s var(--gl-ease); }
        .as-app.is-open .as-side { transform: none; }
        .as-app.is-collapsed .as-label { display: initial; }
        .as-collapse { display: none; }
        .as-menu { display: inline-grid; place-items: center; flex: none; }
        .as-top { padding: 10px 16px; gap: 10px; }
        .as-search { width: auto; flex: 1; margin-left: 0; }
        .as-search span, .as-search kbd { display: none; }
        .as-search { flex: none; width: 38px; height: 38px; padding: 0; justify-content: center; }
        .as-crumbs { flex: 1; }
        .as-new > summary span { display: none; }
        .as-new > summary { width: 38px; height: 38px; padding: 0; justify-content: center; }
        .as-content { padding: 18px 16px 32px; }
    }
    @media (prefers-reduced-motion: reduce) {
        body.as-body::before { animation: none; }
        .as-app, .as-side { transition: none; }
    }
</style>
@endpush
@endonce
