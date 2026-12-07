@extends('layouts.aethryna')

@section('title', 'Search | Admin | Skills Co-op')
@section('meta_robots', 'noindex, nofollow')

@section('content')
@include('admin._nav')

<div class="gl-stage">
    <div class="gl-wrap" style="max-width:820px">
        <header class="gl-head gl-reveal">
            <div>
                <span class="gl-eyebrow">Search</span>
                <h1 class="gl-title">Find <em>anyone</em></h1>
                <p class="gl-sub">By name or email, across registrations, prompt unlocks, accounts, applications and assessments. Press ⌘K or Ctrl+K on any admin screen.</p>
            </div>
        </header>

        <form method="GET" action="{{ route('admin.search') }}" class="gl-card gl-reveal" role="search" style="--i:1; display:flex; gap:10px">
            <label for="search-q" class="sr-only">Name or email</label>
            <input id="search-q" name="q" value="{{ $q }}" placeholder="Name or email" autofocus class="sr-input">
            <button class="gl-btn" type="submit">Search</button>
        </form>

        @if (mb_strlen($q) >= 2)
            @forelse ($groups as $group)
                <section class="gl-card gl-section gl-reveal" style="--i:{{ $loop->index + 2 }}">
                    <div class="gl-card-head"><h2>{{ $group['label'] }}</h2></div>
                    <ul class="gl-list">
                        @foreach ($group['items'] as $item)
                            <li><i class="fas {{ $item['icon'] }} gl-muted" aria-hidden="true"></i><a href="{{ $item['url'] }}">{{ $item['title'] }}</a><span class="gl-small gl-muted" style="margin-left:auto">{{ $item['sub'] }}</span></li>
                        @endforeach
                    </ul>
                </section>
            @empty
                <div class="gl-card gl-section gl-empty">Nobody matches "{{ $q }}".</div>
            @endforelse
        @endif
    </div>
</div>

@push('styles')
<style>
    .sr-input { flex: 1; min-width: 0; border: 1px solid var(--gl-line); border-radius: 100px; padding: 10px 18px; background: rgba(255, 255, 255, 0.7); font-size: 1rem; }
    .sr-input:focus { outline: 3px solid var(--gl-amber); outline-offset: 2px; }
    .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); border: 0; }
</style>
@endpush
@endsection
