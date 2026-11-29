@extends('layouts.aethryna')

@section('title', $post->title.' | Skills Co-op')
@section('meta_title', $post->title.' | Skills Co-op')
@section('meta_description', $post->standfirst)
@section('og_title', $post->title)
@section('og_description', $post->standfirst)

@if ($post->coverImageUrl())
    @section('og_image', $post->coverImageUrl())
    @section('twitter_image', $post->coverImageUrl())
@endif
{{-- A draft has no business in an index while it is being proofread. --}}
@unless ($post->isPublished())
    @section('meta_robots', 'noindex, nofollow')
@endunless

@push('styles')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600..800&display=swap">
    <link rel="alternate" type="application/rss+xml" title="Skills Co-op blog" href="{{ route('blog.feed') }}">
    @include('blog._styles')
@endpush

@section('content')

<div class="bl">

    <section class="bl-hero">
        <div class="bl-wrap">
            <p class="bl-eyebrow">Blog</p>
            <h1>{{ $post->title }}</h1>
            <p class="bl-lede">{{ $post->standfirst }}</p>
        </div>
    </section>

    <section class="bl-body">
        <div class="bl-wrap">

            <a href="{{ route('blog.index') }}" class="bl-back">&larr; All posts</a>

            @unless ($post->isPublished())
                <div class="bl-draft">
                    <strong>Draft.</strong> Only admins can see this page. Publish it from the
                    blog admin to make it public.
                </div>
            @endunless

            <article class="bl-article">
                <div class="bl-byline">
                    @if ($post->authorPhotoUrl())
                        <img class="bl-avatar" src="{{ $post->authorPhotoUrl() }}" alt="" width="44" height="44">
                    @else
                        <span class="bl-avatar bl-avatar-initials" aria-hidden="true">{{ $post->authorInitials() }}</span>
                    @endif
                    <p class="bl-meta">
                        <strong>{{ $post->authorName() }}</strong><br>
                        @if ($post->published_at)
                            {{ $post->published_at->format('j F Y') }} &middot;
                        @endif
                        {{ $post->readingMinutes() }} minute read
                    </p>
                </div>

                @include('blog._share')

                <div class="bl-prose">{!! $post->bodyHtml() !!}</div>

                @include('blog._share')

                <div class="bl-foot">
                    <p>
                        <strong>Skills Co-op</strong> is a community interest company running a free,
                        funded digital skills programme for people facing barriers to employment.
                        No fees, no experience needed.
                    </p>
                    <p>
                        <a href="{{ route('programs') }}">See the courses</a> or
                        <a href="{{ route('register') }}">apply for the next cohort</a>.
                    </p>
                </div>
            </article>

            @include('blog._subscribe')

            @if ($morePosts->isNotEmpty())
                <div class="bl-more">
                    <h2>More from the blog</h2>
                    <ul class="bl-list">
                        @foreach ($morePosts as $more)
                            <li class="bl-card">
                                <h3><a href="{{ $more->url() }}">{{ $more->title }}</a></h3>
                                <p>{{ $more->standfirst }}</p>
                                <p class="bl-meta">
                                    {{ $more->published_at->format('j F Y') }}
                                    &middot; {{ $more->readingMinutes() }} minute read
                                </p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

        </div>
    </section>

</div>

@if ($post->isPublished() && $post->videoSchemas())
{!! \App\Support\StructuredData::script($post->videoSchemas()) !!}
@endif

@if ($post->isPublished())
@php
    $postSchema = \App\Support\StructuredData::clean([
        '@type'         => 'BlogPosting',
        '@id'           => \App\Support\StructuredData::id('blog/'.$post->slug, 'article'),
        'headline'      => $post->title,
        'description'   => $post->standfirst,
        'image'         => $post->coverImageUrl(),
        'datePublished' => $post->published_at->toIso8601String(),
        'dateModified'  => $post->updated_at->toIso8601String(),
        'url'           => $post->url(),
        // The founder's own node when she wrote it, so her posts join up
        // with her profile; otherwise the organisation.
        'author'        => $post->author_name
            ? \App\Support\StructuredData::personRef($post->authorName())
            : ['@id' => \App\Support\StructuredData::organisationId()],
        'publisher'     => \App\Support\StructuredData::organisationRef(),
        'isPartOf'      => ['@id' => \App\Support\StructuredData::websiteId()],
        'mainEntityOfPage' => $post->url(),
    ]);
@endphp
{!! \App\Support\StructuredData::script($postSchema) !!}
@endif

@endsection
