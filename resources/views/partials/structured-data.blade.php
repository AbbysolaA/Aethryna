{{--
    Site-wide structured data.

    Declares the organisation once, on every page, and names its founder. The
    founder link is the point: a name query has no reason to surface Skills
    Co-op unless something machine-readable connects the two, and a person is
    far more likely to be searched for by name than the organisation is.

    Kept to Organization and WebSite here. Person detail lives on the about
    page, where there is actual content about each person to back it up;
    asserting it site-wide on pages with no such content is the kind of thing
    search engines discount.
--}}
{{--
    Built in App\Support\StructuredData, not here: Blade compiles the
    schema.org context key as one of its own directives, which is how the
    live site came to publish PHP source in its place. See that class.
--}}
{!! \App\Support\StructuredData::script(\App\Support\StructuredData::organisation()) !!}
{!! \App\Support\StructuredData::script(\App\Support\StructuredData::website()) !!}
{!! \App\Support\StructuredData::script(\App\Support\StructuredData::webPage(
    trim($__env->yieldContent('title', config('organisation.name'))) ?: config('organisation.name'),
    trim($__env->yieldContent('meta_description', config('organisation.description'))) ?: config('organisation.description'),
    config('organisation.url').(request()->path() === '/' ? '' : '/'.request()->path()),
)) !!}

@stack('structured-data')
