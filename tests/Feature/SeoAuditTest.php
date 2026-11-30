<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The technical SEO audit, kept as a test so it runs on every change:
 * every page in the sitemap is reachable, indexable, canonical and carries
 * valid structured data; the search and AI crawlers we rely on are not
 * shut out; and llms.txt tells assistants the verifiable facts.
 */
class SeoAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        foreach (['Panel4Seeder', 'Panel4SplitSeeder', 'Panel4LineupSeeder', 'Panel4CompleteSeeder', 'FoundersCompleteSeeder'] as $seeder) {
            $this->seed('Database\\Seeders\\'.$seeder);
        }
    }

    /** @return array<int, string> Paths in the sitemap, e.g. "/" and "/programs/x". */
    private function sitemapPaths(): array
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        preg_match_all('#<loc>https://skillscoop\.org([^<]*)</loc>#', $xml, $m);

        return array_map(fn ($p) => $p === '' ? '/' : $p, $m[1]);
    }

    public function test_every_sitemap_page_is_reachable_indexable_canonical_and_valid(): void
    {
        $paths = $this->sitemapPaths();
        $this->assertGreaterThan(20, count($paths));

        $titles = [];

        foreach ($paths as $path) {
            $html = $this->get($path)->assertOk()->getContent();

            preg_match('#<title>(.*?)</title>#s', $html, $title);
            preg_match('#<meta name="description" content="([^"]*)"#', $html, $description);
            preg_match_all('#<link rel="canonical" href="([^"]*)"#', $html, $canonicals);
            preg_match('#<meta name="robots" content="([^"]*)"#', $html, $robots);

            $this->assertNotSame('', trim($title[1] ?? ''), "No title on {$path}");
            $this->assertNotSame('', trim($description[1] ?? ''), "No meta description on {$path}");
            $this->assertCount(1, $canonicals[1], "Expected one canonical on {$path}");
            $this->assertSame('https://skillscoop.org'.($path === '/' ? '' : $path), $canonicals[1][0], "Canonical on {$path}");
            $this->assertStringNotContainsString('noindex', $robots[1] ?? '', "{$path} is in the sitemap but asks not to be indexed");

            preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $blocks);
            $this->assertNotEmpty($blocks[1], "No structured data on {$path}");
            foreach ($blocks[1] as $block) {
                $this->assertStringNotContainsString('<?php', $block, "Template code in the structured data on {$path}");
                $data = json_decode($block, true);
                $this->assertSame(JSON_ERROR_NONE, json_last_error(), "Invalid JSON-LD on {$path}");
                foreach (array_is_list($data) ? $data : [$data] as $node) {
                    $this->assertSame('https://schema.org', $node['@context'] ?? null, "Missing schema.org context on {$path}");
                }
            }

            $titles[trim(html_entity_decode($title[1]))][] = $path;
        }

        $duplicates = array_filter($titles, fn ($pages) => count($pages) > 1);
        $this->assertSame([], $duplicates, 'Pages sharing a title compete with each other in search.');
    }

    public function test_the_sitemap_covers_programmes_and_events(): void
    {
        $paths = $this->sitemapPaths();

        $this->assertContains('/programs', $paths);
        $this->assertContains('/sessions', $paths);
        $this->assertContains('/sessions/founders-build-live', $paths);
        $this->assertNotEmpty(array_filter($paths, fn ($p) => str_starts_with($p, '/programs/')));
        $this->assertStringContainsString('Sitemap: https://skillscoop.org/sitemap.xml', $this->get('/robots.txt')->getContent());
    }

    public function test_search_and_ai_search_crawlers_may_fetch_every_public_page(): void
    {
        $robots = $this->get('/robots.txt')->assertOk()->getContent();

        // The groups that would apply to each crawler: its own, else "*".
        $groups = [];
        $agents = [];
        foreach (preg_split('/\R/', $robots) as $line) {
            $line = trim(preg_replace('/#.*/', '', $line));
            if (preg_match('/^User-agent:\s*(.+)$/i', $line, $m)) {
                $agents[] = strtolower(trim($m[1]));
            } elseif (preg_match('/^Disallow:\s*(.*)$/i', $line, $m)) {
                foreach ($agents as $agent) {
                    $groups[$agent][] = trim($m[1]);
                }
            } elseif (preg_match('/^Allow:/i', $line)) {
                continue;
            } elseif ($line === '') {
                $agents = [];
            }
        }

        foreach (['googlebot', 'bingbot', 'oai-searchbot'] as $crawler) {
            $rules = $groups[$crawler] ?? $groups['*'] ?? [];
            $this->assertNotContains('/', $rules, "{$crawler} is shut out of the whole site");

            foreach ($this->sitemapPaths() as $path) {
                foreach (array_filter($rules) as $rule) {
                    $this->assertFalse(str_starts_with($path, $rule), "{$crawler} is disallowed from {$path} by \"{$rule}\"");
                }
            }
        }
    }

    public function test_the_canonical_names_the_official_address_whatever_host_or_tags(): void
    {
        $html = $this->get('http://www.skillscoop.org/about?utm_source=linkedin&utm_medium=social')->getContent();

        $this->assertStringContainsString('<link rel="canonical" href="https://skillscoop.org/about">', $html);
        $this->assertStringContainsString('<meta property="og:url" content="https://skillscoop.org/about">', $html);
    }

    public function test_llms_txt_states_the_verifiable_facts(): void
    {
        $text = $this->get('/llms.txt')->assertOk()->getContent();

        $this->assertStringContainsString('Company No. 17007317', $text);
        $this->assertStringContainsString('https://find-and-update.company-information.service.gov.uk/company/17007317', $text);
        $this->assertStringContainsString('Founder: Abisola Areola, Founder & Executive Director (https://abisolaareola.com)', $text);
        $this->assertStringContainsString('Prolific North Tech Awards 2026', $text);
        $this->assertStringContainsString('## Programmes open to the founding cohort', $text);
        $this->assertStringContainsString('## Further programme areas', $text);
        $this->assertStringContainsString('not currently taking learners', $text);
        $this->assertStringContainsString('https://skillscoop.org/programs/', $text);

        // A track that is not running is listed by name only, never offered.
        $notRunning = \App\Models\Pathway::active()->where('is_pilot', false)->first();
        $section = substr($text, strpos($text, '## Further programme areas'));
        $this->assertStringContainsString($notRunning->name, $section);
        $this->assertStringNotContainsString($notRunning->name, substr($text, 0, strpos($text, '## Further programme areas')));
        $this->assertStringContainsString('## The Skills Co-op Sessions', $text);
        $this->assertStringContainsString('[Vibe Coding: Founders Build Live](https://skillscoop.org/sessions/founders-build-live)', $text);
        $this->assertStringContainsString('The five free', $text);
        $this->assertStringNotContainsString('four free', $text);
    }

    public function test_search_console_verification_is_preserved(): void
    {
        $file = public_path('googlec84eff80aae46a44.html');

        $this->assertFileExists($file);
        $this->assertSame('google-site-verification: googlec84eff80aae46a44.html', trim(file_get_contents($file)));
    }
}
