<?php

namespace App\Support;

use App\Models\Pathway;
use Illuminate\Support\Str;

/**
 * Every schema.org node the site publishes, and the IDs that join them.
 *
 * Built here, in PHP, never in Blade text. Laravel 12 added an @context
 * Blade directive, so the schema.org key "@context" written inside a
 * template is compiled as a directive: the published JSON stayed valid but
 * its "@context" key became a chunk of PHP source, and search engines
 * could no longer read any of it as schema.org. script() adds @context
 * itself, so templates never need to write it. A test scans the templates
 * to keep it that way.
 *
 * The IDs are the other half. One organisation, one website and one
 * founder, each with a single @id used everywhere, so a course, an event,
 * a job and a blog post all point at the same Skills Co-op rather than
 * describing a fresh copy of it, and the founder is recognisably the same
 * person on skillscoop.org and abisolaareola.com.
 */
class StructuredData
{
    public static function organisationId(): string
    {
        return config('organisation.url').'/#organisation';
    }

    public static function websiteId(): string
    {
        return config('organisation.url').'/#website';
    }

    /**
     * The founder's ID is her own site's, not a section of this one: she is
     * one person across both domains, and her own site is the authority on
     * her. abisolaareola.com publishes the same ID.
     */
    public static function founderId(): ?string
    {
        $founder = self::founder();

        if (! $founder) {
            return null;
        }

        return $founder['canonical_id']
            ?? (isset($founder['url'])
                ? rtrim($founder['url'], '/').'/#person'
                : config('organisation.url').'/about#'.Str::slug($founder['name']));
    }

    /** A person's ID: the founder's shared one, otherwise an about-page anchor. */
    public static function personId(array $person): string
    {
        return ($person['founder'] ?? false) && self::founderId()
            ? self::founderId()
            : config('organisation.url').'/about#'.Str::slug($person['name']);
    }

    public static function founder(): ?array
    {
        return collect(config('organisation.people', []))->firstWhere('founder', true);
    }

    /** A pointer to the organisation, with enough to stand alone if read alone. */
    public static function organisationRef(): array
    {
        return [
            '@type' => 'Organization',
            '@id'   => self::organisationId(),
            'name'  => config('organisation.name'),
            'url'   => config('organisation.url'),
            'logo'  => config('organisation.logo'),
        ];
    }

    /**
     * A speaker or author by name: the founder's node when it is her, so her
     * appearances on panels and posts join up with her profile.
     */
    public static function personRef(string $name, ?string $jobTitle = null): array
    {
        $founder = self::founder();

        if ($founder && strcasecmp(trim($name), $founder['name']) === 0) {
            return ['@type' => 'Person', '@id' => self::founderId(), 'name' => $founder['name']];
        }

        return array_filter(['@type' => 'Person', 'name' => $name, 'jobTitle' => $jobTitle]);
    }

    public static function organisation(): array
    {
        $org = config('organisation');

        return self::clean([
            '@type'         => ['Organization', 'EducationalOrganization'],
            '@id'           => self::organisationId(),
            'name'          => $org['name'],
            'legalName'     => $org['legal_name'],
            'alternateName' => $org['alternate_name'] ?? null,
            'foundingDate'  => $org['founding_date'] ?? null,
            'url'           => $org['url'],
            'logo'          => $org['logo'],
            'email'         => $org['email'],
            'description'   => $org['description'],
            'areaServed'    => $org['area_served'],
            'address'       => self::clean([
                '@type'           => 'PostalAddress',
                'addressLocality' => $org['locality'] ?? null,
                'addressCountry'  => $org['country'] ?? null,
            ]),
            // Third-party recognition, in words a machine can repeat, plus
            // the page that says so, which is what makes it checkable.
            'award' => collect($org['recognition'] ?? [])
                ->map(fn ($r) => $r['label'].' at the '.$r['event'])
                ->values()->all(),
            'subjectOf' => collect($org['recognition'] ?? [])
                ->filter(fn ($r) => ! empty($r['url']))
                ->map(fn ($r) => [
                    '@type' => 'WebPage',
                    'name'  => $r['event'].': '.$r['label'],
                    'url'   => $r['url'],
                ])->values()->all(),
            // The Companies House number, and the official register entry
            // that confirms it, so the legal entity is checkable.
            'identifier' => ! empty($org['company_number']) ? [
                '@type'      => 'PropertyValue',
                'propertyID' => 'Companies House number',
                'value'      => $org['company_number'],
                'url'        => $org['register_url'] ?? null,
            ] : null,
            'sameAs'  => array_values(array_unique(array_filter([
                ...($org['same_as'] ?? []),
                $org['register_url'] ?? null,
            ]))),
            'founder' => self::founder() ? self::person(self::founder()) : null,
            // The programmes, so the organisation and its courses are one
            // connected record rather than separate pages that happen to
            // share a site.
            'hasOfferCatalog' => self::programmeCatalogue(),
        ]);
    }

    public static function website(): array
    {
        return [
            '@type'      => 'WebSite',
            '@id'        => self::websiteId(),
            'url'        => config('organisation.url'),
            'name'       => config('organisation.name'),
            'inLanguage' => 'en-GB',
            'publisher'  => ['@id' => self::organisationId()],
        ];
    }

    public static function webPage(string $name, string $description, string $url): array
    {
        return [
            '@type'       => 'WebPage',
            '@id'         => $url.'#webpage',
            'url'         => $url,
            'name'        => $name,
            'description' => $description,
            'inLanguage'  => 'en-GB',
            'isPartOf'    => ['@id' => self::websiteId()],
            'about'       => ['@id' => self::organisationId()],
        ];
    }

    /** A person from config('organisation.people'). */
    public static function person(array $person): array
    {
        return self::clean([
            '@type'       => 'Person',
            '@id'         => self::personId($person),
            'name'          => $person['name'],
            'alternateName' => $person['alternate_name'] ?? null,
            'jobTitle'    => $person['job_title'] ?? null,
            'description' => $person['description'] ?? null,
            'image'       => $person['image'] ?? null,
            'url'         => $person['url'] ?? config('organisation.url').'/about#'.Str::slug($person['name']),
            'knowsAbout'  => $person['knows_about'] ?? [],
            'sameAs'      => $person['same_as'] ?? [],
            'worksFor'    => ['@id' => self::organisationId()],
        ]);
    }

    /**
     * A node ID for a page on this site, from the configured public address
     * rather than whichever host served the request, so every ID agrees.
     */
    public static function id(string $path, string $fragment): string
    {
        return config('organisation.url').'/'.ltrim($path, '/').'#'.$fragment;
    }

    /** Course IDs match the ones the programme pages publish. */
    public static function courseId(string $slug): string
    {
        return self::id('programs/'.$slug, 'course');
    }

    /**
     * The tracks open to the founding cohort, and only those: the others
     * have pages but take no learners, and listing them as free offers
     * would tell search engines and assistants something untrue.
     *
     * Each course is complete enough to stand on its own (name, description,
     * provider, url). Google reads every Course node it finds as a course
     * and rejects one with a name and link alone: the first version of
     * this list failed the Rich Results Test 17 times over for that reason.
     */
    private static function programmeCatalogue(): ?array
    {
        try {
            $pathways = Pathway::active()->where('is_pilot', true)->orderBy('name')->get();
        } catch (\Throwable) {
            // No database (a page rendered mid-deploy): the organisation still
            // describes itself, just without its catalogue.
            return null;
        }

        if ($pathways->isEmpty()) {
            return null;
        }

        return [
            '@type' => 'OfferCatalog',
            'name'  => 'Programmes open to the founding cohort',
            'itemListElement' => $pathways->map(fn ($p) => [
                '@type'         => 'Offer',
                'price'         => '0',
                'priceCurrency' => 'GBP',
                'itemOffered'   => [
                    '@type'       => 'Course',
                    '@id'         => self::courseId($p->slug),
                    'name'        => $p->name,
                    'description' => $p->metaDescription(),
                    'url'         => config('organisation.url').'/programs/'.$p->slug,
                    'provider'    => self::organisationRef(),
                ],
            ])->all(),
        ];
    }

    /**
     * The <script> tag for one node or a list of nodes, @context included.
     *
     * JSON_HEX_TAG so a "</script>" inside a title or description cannot
     * end the block early; it is still the same string to a JSON reader.
     */
    public static function script(array $data): string
    {
        $data = array_is_list($data)
            ? array_map(fn ($node) => ['@context' => 'https://schema.org'] + $node, $data)
            : ['@context' => 'https://schema.org'] + $data;

        return '<script type="application/ld+json">'
            .json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
            .'</script>';
    }

    /** Drop empty fields: a missing value is better than a null one. */
    public static function clean(array $node): array
    {
        return array_filter($node, fn ($v) => $v !== null && $v !== [] && $v !== '');
    }
}
