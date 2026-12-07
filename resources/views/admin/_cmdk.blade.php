{{--
    ⌘K / Ctrl+K: find anyone, any session, any admin screen, from anywhere
    in the admin.

    A native <dialog>, so focus is held inside it, Esc closes it and the
    page behind is inert without any of that being hand-built. The search
    form underneath is a plain GET to /admin/search, so with no JavaScript
    the button still leads to a working search page.
--}}
@php
    $cmdkPages = collect($adminSections ?? [])->flatMap(fn ($items, $group) => collect($items)->map(fn ($i) => [
        'title' => $i['label'], 'sub' => $group, 'url' => route($i['route']), 'icon' => 'fa-arrow-right',
    ]))->prepend(['title' => 'Dashboard', 'sub' => 'Overview', 'url' => route('admin.dashboard'), 'icon' => 'fa-arrow-right'])->values();
@endphp

<dialog class="ck" id="cmdk" aria-label="Search the admin">
    <form method="GET" action="{{ route('admin.search') }}" class="ck-form" role="search">
        <i class="fas fa-magnifying-glass ck-icon" aria-hidden="true"></i>
        <input type="search" name="q" class="ck-input" placeholder="Search people, sessions, speakers or screens" autocomplete="off"
               role="combobox" aria-expanded="true" aria-controls="cmdk-results" aria-autocomplete="list">
        <kbd class="ck-esc">Esc</kbd>
    </form>
    <div class="ck-results" id="cmdk-results" role="listbox" aria-label="Results"></div>
    <p class="ck-foot"><span><kbd>↑</kbd><kbd>↓</kbd> to move</span><span><kbd>Enter</kbd> to open</span><span class="ck-status" aria-live="polite"></span></p>
</dialog>

@push('styles')
<style>
    .ck-trigger { display: inline-flex; align-items: center; gap: 8px; margin-left: 18px; padding: 6px 12px; border-radius: 100px; border: 1px solid rgba(3, 139, 137, 0.22); background: #fff; color: var(--ath-deep, #055860); font-weight: 600; font-size: 0.85rem; cursor: pointer; white-space: nowrap; }
    .ck-trigger:hover { background: rgba(3, 139, 137, 0.07); }
    .ck-trigger kbd, .ck kbd { font-family: 'IBM Plex Mono', monospace; font-size: 0.68rem; padding: 2px 6px; border-radius: 6px; background: rgba(5, 88, 96, 0.08); color: var(--gl-muted); }
    .ad-nav-inner > .ck-trigger:first-child { margin-left: auto; }
    .ck {
        width: min(640px, calc(100vw - 32px)); max-height: min(560px, 80vh); padding: 0; margin: 12vh auto auto;
        border: 1px solid rgba(255, 255, 255, 0.8); border-radius: 22px; overflow: hidden;
        background: rgba(255, 255, 255, 0.78); -webkit-backdrop-filter: blur(24px) saturate(160%); backdrop-filter: blur(24px) saturate(160%);
        box-shadow: 0 40px 80px -30px rgba(5, 60, 66, 0.55); color: var(--gl-text); font-family: 'Karla', sans-serif;
    }
    .ck[open] { display: flex; flex-direction: column; animation: ck-in .28s var(--gl-ease); }
    .ck::backdrop { background: rgba(5, 40, 44, 0.35); -webkit-backdrop-filter: blur(4px); backdrop-filter: blur(4px); }
    @keyframes ck-in { from { opacity: 0; transform: translateY(-10px) scale(.98); } }
    .ck-form { display: flex; align-items: center; gap: 12px; padding: 16px 18px; border-bottom: 1px solid var(--gl-line); }
    .ck-icon { color: var(--gl-teal); }
    .ck .ck-input { flex: 1; min-width: 0; border: 0 !important; background: transparent !important; box-shadow: none !important; padding: 4px 0 !important; font-size: 1.05rem; color: var(--gl-ink); outline: none !important; }
    .ck-results { overflow-y: auto; padding: 8px; flex: 1; }
    .ck-group { font-family: 'IBM Plex Mono', monospace; font-size: 0.62rem; letter-spacing: 1.4px; text-transform: uppercase; color: var(--gl-muted); padding: 10px 10px 4px; }
    .ck-item { display: flex; align-items: center; gap: 12px; padding: 10px; border-radius: 12px; color: var(--gl-ink); text-decoration: none; }
    .ck-item i { width: 30px; height: 30px; border-radius: 10px; display: grid; place-items: center; background: rgba(3, 139, 137, 0.1); color: var(--gl-teal); font-size: 0.8rem; flex: none; }
    .ck-item strong { display: block; font-weight: 700; }
    .ck-item span { font-size: 0.8rem; color: var(--gl-muted); }
    .ck-item[aria-selected="true"] { background: var(--gl-deep); color: #fff; }
    .ck-item[aria-selected="true"] span { color: rgba(255, 255, 255, 0.75); }
    .ck-item[aria-selected="true"] i { background: rgba(255, 255, 255, 0.15); color: #fff; }
    .ck-empty { padding: 26px; text-align: center; color: var(--gl-muted); }
    .ck-foot { display: flex; gap: 16px; margin: 0; padding: 10px 18px; border-top: 1px solid var(--gl-line); font-size: 0.78rem; color: var(--gl-muted); }
    .ck-status { margin-left: auto; }
    @media (prefers-reduced-motion: reduce) { .ck[open] { animation: none; } }
</style>
@endpush

@push('scripts')
<script>
(function () {
    var dialog = document.getElementById('cmdk');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    var input = dialog.querySelector('.ck-input');
    var list = document.getElementById('cmdk-results');
    var status = dialog.querySelector('.ck-status');
    var pages = @json($cmdkPages);
    var endpoint = @json(route('admin.search'));
    var items = [], active = 0, timer = null, seq = 0;

    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]; }); }

    function render(groups) {
        items = [];
        var html = '';
        groups.forEach(function (g) {
            if (!g.items.length) return;
            html += '<div class="ck-group" role="presentation">' + esc(g.label) + '</div>';
            g.items.forEach(function (it) {
                var id = 'ck-opt-' + items.length;
                items.push(it);
                html += '<a class="ck-item" role="option" id="' + id + '" href="' + esc(it.url) + '" aria-selected="false">'
                    + '<i class="fas ' + esc(it.icon || 'fa-arrow-right') + '" aria-hidden="true"></i>'
                    + '<div><strong>' + esc(it.title) + '</strong><span>' + esc(it.sub || '') + '</span></div></a>';
            });
        });
        list.innerHTML = html || '<div class="ck-empty">Nothing matches. Try a name, an email or a session.</div>';
        active = 0;
        highlight();
        status.textContent = items.length ? items.length + ' result' + (items.length === 1 ? '' : 's') : '';
    }

    function highlight() {
        list.querySelectorAll('.ck-item').forEach(function (el, i) {
            el.setAttribute('aria-selected', i === active ? 'true' : 'false');
            if (i === active) { el.scrollIntoView({ block: 'nearest' }); input.setAttribute('aria-activedescendant', el.id); }
        });
    }

    function matchingPages(q) {
        q = q.toLowerCase();
        return pages.filter(function (p) { return !q || p.title.toLowerCase().indexOf(q) !== -1 || p.sub.toLowerCase().indexOf(q) !== -1; }).slice(0, q ? 5 : 8);
    }

    function search() {
        var q = input.value.trim();
        var pageGroup = { label: 'Screens', items: matchingPages(q) };
        if (q.length < 2) { render([pageGroup]); return; }
        var mine = ++seq;
        status.textContent = 'Searching…';
        fetch(endpoint + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : { groups: [] }; })
            .then(function (data) { if (mine === seq) render((data.groups || []).concat(pageGroup.items.length ? [pageGroup] : [])); })
            .catch(function () { if (mine === seq) render([pageGroup]); });
    }

    function open() {
        if (dialog.open) return;
        dialog.showModal();
        input.value = '';
        search();
        input.focus();
    }

    document.addEventListener('keydown', function (e) {
        if ((e.metaKey || e.ctrlKey) && (e.key === 'k' || e.key === 'K')) { e.preventDefault(); dialog.open ? dialog.close() : open(); }
    });
    document.querySelectorAll('[data-cmdk-open]').forEach(function (b) { b.addEventListener('click', function (e) { e.preventDefault(); open(); }); });

    input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(search, 160); });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown') { e.preventDefault(); if (items.length) { active = (active + 1) % items.length; highlight(); } }
        else if (e.key === 'ArrowUp') { e.preventDefault(); if (items.length) { active = (active - 1 + items.length) % items.length; highlight(); } }
        else if (e.key === 'Enter' && items[active]) { e.preventDefault(); window.location.href = items[active].url; }
        // A search field's own Escape only clears it; close the palette instead.
        else if (e.key === 'Escape') { e.preventDefault(); dialog.close(); }
    });
    // A click on the backdrop closes it.
    dialog.addEventListener('click', function (e) { if (e.target === dialog) dialog.close(); });
})();
</script>
@endpush
