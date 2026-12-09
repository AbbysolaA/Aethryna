@extends('layouts.aethryna')

@section('title', 'Mailing list sync | Admin | Skills Co-op')
@section('meta_robots', 'noindex, nofollow')

@section('content')
@include('admin._nav')

<div class="gl-stage">
    <div class="gl-wrap" style="max-width:920px">
        @include('admin._glass-flash')

        <header class="gl-head gl-reveal">
            <div>
                <span class="gl-eyebrow">Site</span>
                <h1 class="gl-title">Mailing list <em>sync</em></h1>
                <p class="gl-sub">People who signed up on the site but did not make it into EmailOctopus. They are all safe in the site's own records, and Campaigns still reaches them; this is only about the EmailOctopus list.</p>
            </div>
            @if ($failures->isNotEmpty())
                <form method="POST" action="{{ route('admin.sync.retry') }}">
                    @csrf
                    <button class="gl-btn" type="submit"><i class="fas fa-rotate" aria-hidden="true"></i> Try them all again</button>
                </form>
            @endif
        </header>

        @unless ($configured)
            <div class="gl-card gl-flash" role="alert" style="border-left:4px solid var(--gl-amber)">
                EmailOctopus is not connected on this server, so no one is being added to it. Set <code>EMAILOCTOPUS_API_KEY</code> and <code>EMAILOCTOPUS_LIST_ID</code> in the server's <code>.env</code>, then run <code>php artisan config:clear</code>.
            </div>
        @endunless

        <section class="gl-card gl-reveal" style="--i:1" aria-labelledby="open-h">
            <div class="gl-card-head"><h2 id="open-h">Not in EmailOctopus</h2><span class="gl-chip is-plain {{ $failures->isNotEmpty() ? 'is-warn' : '' }}">{{ $failures->count() }}</span></div>
            @if ($failures->isEmpty())
                <div class="gl-empty"><i class="fas fa-circle-check" aria-hidden="true"></i><br>Everyone has reached EmailOctopus.</div>
            @else
                <div class="gl-scroll">
                    <table class="gl-table">
                        <thead><tr><th>Email</th><th>Tags</th><th>Why</th><th>Tries</th><th>Last tried</th></tr></thead>
                        <tbody>
                            @foreach ($failures as $f)
                                <tr>
                                    <td><a href="{{ route('admin.people.show', rawurlencode($f->email)) }}">{{ $f->email }}</a></td>
                                    <td>{{ implode(', ', $f->tags ?? []) }}</td>
                                    <td class="gl-small">{{ $f->reason }}</td>
                                    <td>{{ $f->attempts }}</td>
                                    <td class="gl-small">{{ $f->updated_at->timezone('Europe/London')->format('j M, H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($resolved->isNotEmpty())
            <section class="gl-card gl-section gl-reveal" style="--i:2" aria-labelledby="done-h">
                <div class="gl-card-head"><h2 id="done-h">Recently fixed</h2></div>
                <ul class="gl-list gl-small">
                    @foreach ($resolved as $f)
                        <li><span>{{ $f->email }}</span><span class="gl-muted" style="margin-left:auto">added {{ $f->resolved_at->timezone('Europe/London')->format('j M, H:i') }}</span></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</div>
@endsection
