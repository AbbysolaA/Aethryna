<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The organisation and founder identity, as the server actually renders it:
 * a valid schema.org context, the Companies House registration, and one
 * founder ID shared with abisolaareola.com.
 */
class IdentityStructuredDataTest extends TestCase
{
    use RefreshDatabase;

    private const REGISTER = 'https://find-and-update.company-information.service.gov.uk/company/17007317';

    /** Decode the actual server-rendered JSON-LD, not only the source strings. */
    private function schemaFor(string $path): array
    {
        $html = $this->get($path)->assertOk()->getContent();
        preg_match_all('/<script\s+type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $html, $matches);
        $this->assertNotEmpty($matches[1], $path);

        $nodes = [];
        foreach ($matches[1] as $raw) {
            $data = json_decode(trim($raw), true, 512, JSON_THROW_ON_ERROR);
            foreach (array_is_list($data) ? $data : [$data] as $node) {
                $this->assertSame('https://schema.org', $node['@context'] ?? null, 'Valid JSON-LD context on '.$path);
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    public function test_public_identity_uses_valid_context_and_shared_founder_id(): void
    {
        foreach (['/', '/about', '/programs'] as $path) {
            $org = collect($this->schemaFor($path))->firstWhere('@id', 'https://skillscoop.org/#organisation');

            $this->assertNotNull($org, $path);
            $this->assertSame('17007317', $org['identifier']['value']);
            $this->assertSame('Companies House number', $org['identifier']['propertyID']);
            $this->assertSame(self::REGISTER, $org['identifier']['url']);
            $this->assertContains(self::REGISTER, $org['sameAs']);
            $this->assertSame('https://abisolaareola.com/#person', $org['founder']['@id']);
            $this->assertContains('Abisola Abby Areola', $org['founder']['alternateName']);
        }

        $person = collect($this->schemaFor('/about'))->firstWhere('@id', 'https://abisolaareola.com/#person');
        $this->assertNotNull($person);
        $this->assertSame('https://skillscoop.org/#organisation', $person['worksFor']['@id']);
        $this->assertSame('https://abisolaareola.com', $person['url']);
    }

    public function test_the_about_page_links_the_official_biography(): void
    {
        $this->get('/about')
            ->assertOk()
            ->assertSee('href="https://abisolaareola.com/about"', false)
            ->assertSee('Official biography');
    }

    public function test_the_registration_matches_what_the_site_already_states(): void
    {
        // The footer and privacy policy already name the company number;
        // the structured data must not contradict them.
        $this->get('/privacy')->assertOk()->assertSee('17007317');
        $this->get('/')->assertOk()->assertSee('Company No. <strong>17007317</strong>', false);
    }

    public function test_no_education_or_unrelated_ventures_are_attached_to_the_founder(): void
    {
        $founder = collect(config('organisation.people'))->firstWhere('founder', true);
        $encoded = json_encode($founder);

        foreach (['MSc', 'BSc', 'PhD', 'University', 'Understudy'] as $word) {
            $this->assertStringNotContainsStringIgnoringCase($word, $encoded);
        }
    }
}
