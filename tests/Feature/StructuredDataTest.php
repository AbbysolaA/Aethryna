<?php

namespace Tests\Feature;

use App\Models\PanelSession;
use App\Models\PanelSpeaker;
use App\Models\Pathway;
use App\Models\Post;
use App\Models\VolunteerRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The structured data search engines read: well formed on every page that
 * publishes it, and joined up, so the organisation, its founder, its
 * programmes, events, jobs and posts read as one connected record.
 *
 * Exists because the live site shipped PHP source in place of every
 * "@context" key once Laravel 12 added an @context Blade directive, and
 * nothing noticed: the JSON was still valid JSON.
 */
class StructuredDataTest extends TestCase
{
    use RefreshDatabase;

    private const FOUNDER_ID = 'https://abisolaareola.com/#person';

    private const ORG_ID = 'https://skillscoop.org/#organisation';

    /** @return array<int, array> Every JSON-LD node on the page, lists flattened. */
    private function nodes(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();

        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $this->assertNotEmpty($m[1], "No structured data on {$url}");

        $nodes = [];

        foreach ($m[1] as $block) {
            $this->assertStringNotContainsString('<?php', $block, "Template code leaked into the structured data on {$url}");
            $this->assertStringNotContainsString('contextArgs', $block, "Template code leaked into the structured data on {$url}");

            $data = json_decode($block, true);
            $this->assertSame(JSON_ERROR_NONE, json_last_error(), "Invalid JSON-LD on {$url}: ".json_last_error_msg());

            foreach (array_is_list($data) ? $data : [$data] as $node) {
                $this->assertSame('https://schema.org', $node['@context'] ?? null, "A node on {$url} has no schema.org context");
                $this->assertArrayHasKey('@type', $node, "A node on {$url} has no type");
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    private function ofType(array $nodes, string $type): ?array
    {
        foreach ($nodes as $node) {
            if (in_array($type, (array) $node['@type'], true)) {
                return $node;
            }
        }

        return null;
    }

    public function test_no_template_writes_the_context_key_where_blade_would_compile_it(): void
    {
        $offenders = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            // Comments are stripped before Blade compiles; anything else counts.
            $body = preg_replace('/\{\{--.*?--\}\}/s', '', file_get_contents($file->getPathname()));

            if (str_contains($body, '@context')) {
                $offenders[] = str_replace(resource_path('views').'/', '', $file->getPathname());
            }
        }

        $this->assertSame([], $offenders, 'Blade compiles "@context" as a directive. Build the node in App\Support\StructuredData instead.');
    }

    public function test_the_homepage_publishes_a_connected_organisation(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $nodes = $this->nodes('/');
        $org = $this->ofType($nodes, 'Organization');

        $this->assertSame(self::ORG_ID, $org['@id']);
        $this->assertSame('Aethryna Digital Skills Co-op CIC', $org['legalName']);

        // The founder, by the ID both of her websites use.
        $this->assertSame(self::FOUNDER_ID, $org['founder']['@id']);
        $this->assertSame('Abisola Areola', $org['founder']['name']);
        $this->assertSame('Founder & Executive Director', $org['founder']['jobTitle']);
        $this->assertSame(['Abisola Abby Areola', 'Abby Areola'], $org['founder']['alternateName']);
        $this->assertContains('https://www.linkedin.com/in/abisolaareola', $org['founder']['sameAs']);

        // Independent recognition, with the page that corroborates it.
        $this->assertStringContainsString('Prolific North Tech Awards 2026', $org['award'][0]);
        $this->assertSame(
            'https://www.prolificnorth.co.uk/awards/tech-awards/tech-awards-2026-shortlist/',
            $org['subjectOf'][0]['url']
        );

        // Its programmes, by the same IDs the programme pages publish: only
        // the tracks taking learners, each a complete course in itself.
        $open = Pathway::active()->where('is_pilot', true)->orderBy('name')->get();
        $items = collect($org['hasOfferCatalog']['itemListElement'])->pluck('itemOffered');

        $this->assertSame(
            $open->map(fn ($p) => 'https://skillscoop.org/programs/'.$p->slug.'#course')->all(),
            $items->pluck('@id')->all()
        );
        foreach ($items as $course) {
            $this->assertNotEmpty($course['description'], $course['name'].' has no description');
            $this->assertSame(self::ORG_ID, $course['provider']['@id']);
            $this->assertSame('Skills Co-op', $course['provider']['name']);
        }

        $this->assertSame(self::ORG_ID, $this->ofType($nodes, 'WebSite')['publisher']['@id']);
        $this->assertSame(self::ORG_ID, $this->ofType($nodes, 'WebPage')['about']['@id']);
    }

    public function test_the_about_page_describes_the_founder_with_the_shared_id(): void
    {
        $person = $this->ofType($this->nodes('/about'), 'Person');

        $this->assertSame(self::FOUNDER_ID, $person['@id']);
        $this->assertSame('https://abisolaareola.com', $person['url']);
        $this->assertSame(self::ORG_ID, $person['worksFor']['@id']);
    }

    public function test_a_programme_page_is_a_course_from_the_organisation(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $pathway = Pathway::active()->first();

        $course = $this->ofType($this->nodes('/programs/'.$pathway->slug), 'Course');

        $this->assertSame('https://skillscoop.org/programs/'.$pathway->slug.'#course', $course['@id']);
        $this->assertSame(self::ORG_ID, $course['provider']['@id']);
        $this->assertSame('Skills Co-op', $course['provider']['name']);
    }

    public function test_a_panel_event_links_its_organiser_and_the_founder_as_speaker(): void
    {
        $this->travelTo('2026-10-12 12:00:00');

        $panel = PanelSession::create([
            'title' => 'The Skills Co-op Sessions: Panel 4', 'slug' => 'panel-4',
            'tagline' => 'Vibe Coding: Live Builds', 'description' => 'D',
            'event_date' => '2026-10-20 18:30:00', 'status' => 'upcoming', 'sort_order' => 4,
        ]);
        foreach (['Abisola Areola', 'Ore Badmus'] as $i => $name) {
            $speaker = PanelSpeaker::create(['name' => $name, 'title' => 'Founder', 'bio' => 'B.']);
            $panel->speakers()->attach($speaker->id, ['sort_order' => $i + 1]);
        }

        $event = $this->ofType($this->nodes('/sessions/panel-4'), 'Event');

        $this->assertSame('https://skillscoop.org/sessions/panel-4#event', $event['@id']);
        $this->assertSame(self::ORG_ID, $event['organizer']['@id']);
        $this->assertSame(self::FOUNDER_ID, $event['performer'][0]['@id']);
        $this->assertSame('Ore Badmus', $event['performer'][1]['name']);
        $this->assertArrayNotHasKey('@id', $event['performer'][1]);
    }

    public function test_a_job_posting_names_the_hiring_organisation_by_id(): void
    {
        VolunteerRole::create([
            'title' => 'Programme Coordinator', 'slug' => 'programme-coordinator',
            'engagement_type' => 'employee', 'summary' => 'Coordinate the cohort.',
            'description' => 'Coordinate the cohort, day to day.', 'apply_email' => 'hr@skillscoop.org',
            'grants_access' => 'volunteer', 'is_open' => true,
        ]);

        $job = $this->ofType($this->nodes('/careers/programme-coordinator'), 'JobPosting');

        $this->assertSame(self::ORG_ID, $job['hiringOrganization']['@id']);
        $this->assertSame('Skills Co-op', $job['hiringOrganization']['name']);
        $this->assertSame('Aethryna Digital Skills Co-op CIC', $job['hiringOrganization']['legalName']);
    }

    public function test_a_blog_post_by_the_founder_links_her_and_the_publisher(): void
    {
        Post::create([
            'title' => 'Owning the output', 'slug' => 'owning-the-output',
            'standfirst' => 'The AI drafts. You decide.', 'body' => "Words.\n\n</script><b>not code</b>",
            'author_name' => 'Abisola Areola', 'published_at' => now()->subDay(),
        ]);

        $post = $this->ofType($this->nodes('/blog/owning-the-output'), 'BlogPosting');

        $this->assertSame(self::FOUNDER_ID, $post['author']['@id']);
        $this->assertSame(self::ORG_ID, $post['publisher']['@id']);
        $this->assertSame('https://skillscoop.org/email/skills-coop-mark.png', $post['publisher']['logo']);
    }

    public function test_the_discovery_session_event_is_well_formed(): void
    {
        $this->travelTo('2026-08-20 12:00:00');
        $this->seed(\Database\Seeders\DiscoverySessionSeeder::class);

        $event = $this->ofType($this->nodes('/discovery-session'), 'Event');

        $this->assertSame(self::ORG_ID, $event['organizer']['@id']);
        $this->assertSame('GB', $event['location']['address']['addressCountry']);
    }

    public function test_a_title_cannot_break_out_of_the_script_block(): void
    {
        $script = \App\Support\StructuredData::script(['@type' => 'Thing', 'name' => '</script><script>alert(1)</script>']);

        // Only the closing tag the method adds itself.
        $this->assertSame(1, substr_count($script, '</script>'));

        preg_match('#<script type="application/ld\+json">(.*)</script>#s', $script, $m);
        $this->assertSame('</script><script>alert(1)</script>', json_decode($m[1], true)['name']);
    }
}
