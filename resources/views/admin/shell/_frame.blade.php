{{--
    The admin app shell: a sidebar for every destination, a slim top bar with
    search, and the screen's own content filling the rest. Replaces the public
    header and footer on admin screens (see layouts.aethryna).

    The sidebar is labelled and grouped, with counts for things waiting on a
    person, and collapses to an icon rail; the choice is remembered on this
    device. On a phone it slides in from the left.
--}}
@php
    $menu = \App\Support\AdminMenu::sections(null, true);
    [$shellGroup, $shellItem] = \App\Support\AdminMenu::current($menu);
    $me = auth()->user();
    $initials = collect(preg_split('/\s+/', trim((string) $me->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: 'SC';
    $homeRoute = $me->isAdmin() ? 'admin.dashboard' : $me->homeRoute();
@endphp

<div class="as-app" data-as-app>
    <aside class="as-side" id="as-side" aria-label="Admin navigation">
        <div class="as-brand">
            <a href="{{ route($homeRoute) }}" class="as-brand-link">
                <span class="as-logo" aria-hidden="true"><img src="{{ asset('android-chrome-192x192.png') }}" alt="" width="34" height="34"></span>
                <span class="as-label as-brand-text"><strong>Skills Co-op</strong><small>Admin</small></span>
            </a>
            <button type="button" class="as-collapse" data-as-collapse aria-label="Collapse the sidebar" aria-controls="as-side" aria-expanded="true">
                <i class="fas fa-angles-left" aria-hidden="true"></i>
            </button>
        </div>

        <nav class="as-nav">
            @if ($me->isAdmin())
                <a href="{{ route('admin.dashboard') }}" @class(['as-link', 'is-current' => request()->routeIs('admin.dashboard')]) data-tip="Dashboard" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                    <i class="fas fa-house" aria-hidden="true"></i><span class="as-label">Dashboard</span>
                </a>
            @endif

            @foreach ($menu as $group => $items)
                <div class="as-group">
                    <span class="as-group-label as-label">{{ $group }}</span>
                    @foreach ($items as $item)
                        @php($isCurrent = $shellItem && $shellItem['route'] === $item['route'])
                        <a href="{{ route($item['route']) }}" @class(['as-link', 'is-current' => $isCurrent]) data-tip="{{ $item['label'] }}" @if ($isCurrent) aria-current="page" @endif>
                            <i class="fas {{ $item['icon'] }}" aria-hidden="true"></i>
                            <span class="as-label">{{ $item['label'] }}</span>
                            @if ($item['badge'])
                                <span class="as-badge" aria-label="{{ $item['badge'] }} waiting">{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>

        <div class="as-side-foot">
            <a href="{{ route('home') }}" class="as-link" data-tip="View the site"><i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i><span class="as-label">View the site</span></a>
            <div class="as-me">
                <span class="as-avatar" aria-hidden="true">{{ $initials }}</span>
                <span class="as-label as-me-text"><strong>{{ $me->name }}</strong><small>{{ ucfirst($me->role) }}</small></span>
                <form method="POST" action="{{ route('logout') }}" class="as-label">
                    @csrf
                    <button type="submit" class="as-signout" aria-label="Sign out" title="Sign out"><i class="fas fa-right-from-bracket" aria-hidden="true"></i></button>
                </form>
            </div>
        </div>
    </aside>

    <div class="as-scrim" data-as-close hidden></div>

    <div class="as-main">
        <header class="as-top" role="banner">
            <button type="button" class="as-menu" data-as-open aria-label="Open the menu" aria-controls="as-side" aria-expanded="false"><i class="fas fa-bars" aria-hidden="true"></i></button>

            <div class="as-crumbs">
                @if ($shellGroup)
                    <span class="as-crumb-group">{{ $shellGroup }}</span><span aria-hidden="true">/</span>
                    <span class="as-crumb-page" aria-current="page">{{ $shellItem['label'] }}</span>
                @elseif (request()->routeIs('admin.dashboard'))
                    <span class="as-crumb-page">Dashboard</span>
                @elseif (request()->routeIs('admin.people.*'))
                    <span class="as-crumb-group">People</span><span aria-hidden="true">/</span><span class="as-crumb-page">Person</span>
                @else
                    <span class="as-crumb-page">Admin</span>
                @endif
            </div>

            @if ($me->isAdmin())
                <a href="{{ route('admin.search') }}" class="as-search" data-cmdk-open>
                    <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                    <span>Search people, sessions, screens</span>
                    <kbd>⌘K</kbd>
                </a>

                <details class="as-new">
                    <summary><i class="fas fa-plus" aria-hidden="true"></i> <span>New</span></summary>
                    <div class="as-new-menu">
                        <a href="{{ route('admin.panels.create') }}"><i class="fas fa-microphone-lines" aria-hidden="true"></i> Session</a>
                        <a href="{{ route('admin.posts.create') }}"><i class="fas fa-pen-nib" aria-hidden="true"></i> Blog post</a>
                        <a href="{{ route('admin.volunteer-roles.create') }}"><i class="fas fa-briefcase" aria-hidden="true"></i> Position</a>
                        <a href="{{ route('admin.staff.create') }}"><i class="fas fa-user-plus" aria-hidden="true"></i> Staff invite</a>
                        <a href="{{ route('admin.risks.create') }}"><i class="fas fa-clipboard-check" aria-hidden="true"></i> Risk</a>
                    </div>
                </details>
            @endif
        </header>

        <main id="main-content" class="as-content">
            @yield('content')
        </main>
    </div>
</div>

{{-- Styles are pushed from admin._nav (admin.shell._styles): this frame
     renders after the page head, too late to push into it. --}}

@push('scripts')
<script>
(function () {
    var app = document.querySelector('[data-as-app]');
    if (!app) return;
    var side = document.getElementById('as-side');
    var scrim = app.querySelector('[data-as-close]');
    var openBtn = app.querySelector('[data-as-open]');
    var collapseBtn = app.querySelector('[data-as-collapse]');

    // Remember collapsed or open on this device. Storage can be blocked;
    // the sidebar simply starts open then.
    try { if (localStorage.getItem('sc-admin-rail') === '1') { app.classList.add('is-collapsed'); collapseBtn.setAttribute('aria-expanded', 'false'); } } catch (e) {}

    collapseBtn.addEventListener('click', function () {
        var collapsed = app.classList.toggle('is-collapsed');
        collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        collapseBtn.setAttribute('aria-label', collapsed ? 'Expand the sidebar' : 'Collapse the sidebar');
        try { localStorage.setItem('sc-admin-rail', collapsed ? '1' : '0'); } catch (e) {}
    });

    function setOpen(open) {
        app.classList.toggle('is-open', open);
        scrim.hidden = !open;
        openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) { var first = side.querySelector('.as-link'); if (first) first.focus(); }
    }
    openBtn.addEventListener('click', function () { setOpen(true); });
    scrim.addEventListener('click', function () { setOpen(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && app.classList.contains('is-open')) { setOpen(false); openBtn.focus(); } });

    // Close the New menu when clicking elsewhere.
    document.addEventListener('click', function (e) {
        document.querySelectorAll('.as-new[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
    });
})();
</script>
@endpush
