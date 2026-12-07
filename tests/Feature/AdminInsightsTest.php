<?php

namespace Tests\Feature;

use App\Models\PanelSession;
use App\Models\PanelSpeaker;
use App\Models\PromptUnlock;
use App\Models\SessionPrompt;
use App\Models\SessionRegistration;
use App\Models\SpeakerApplication;
use App\Models\User;
use App\Support\Insights\Funnels;
use App\Support\Insights\Retention;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The dashboard overview, speaker tracker, audience retention, funnels,
 * ⌘K search and the public prompts library.
 */
class AdminInsightsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-07 12:00:00');
        $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Abisola Areola']);
    }

    private function panel(string $slug, string $date, array $extra = []): PanelSession
    {
        return PanelSession::create(array_merge([
            'title' => $slug, 'slug' => $slug, 'tagline' => ucwords(str_replace('-', ' ', $slug)),
            'description' => 'D', 'event_date' => $date, 'status' => now()->gt($date) ? 'past' : 'upcoming', 'sort_order' => 1,
        ], $extra));
    }

    private function register(string $email, ?PanelSession $panel, array $extra = []): SessionRegistration
    {
        return SessionRegistration::create(array_merge([
            'name' => ucfirst(strtok($email, '@')), 'email' => $email, 'interest_type' => 'attendee',
            'panel_session_id' => $panel?->id,
        ], $extra));
    }

    public function test_the_dashboard_greets_shows_trends_and_what_needs_attention(): void
    {
        $past = $this->panel('panel-4', '2026-11-18 18:30:00');
        $next = $this->panel('panel-5', '2026-12-09 18:30:00', ['format' => 'online']);
        $this->register('ada@example.org', $past, ['confirmation_sent_at' => now()]);
        SpeakerApplication::forceCreate(['name' => 'Pat', 'email' => 'pat@example.org', 'status' => 'new', 'bio' => 'B', 'talk_title' => 'T', 'talk_summary' => 'S']);

        $this->actingAs($this->admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Abisola')
            ->assertSee('Contacts in the bank')
            ->assertSee('To do')
            ->assertSee('Month at a glance')
            // Happened, no recording.
            ->assertSee('Panel 4 has happened but has no recording link yet.')
            // Online, in two days, no link.
            ->assertSee('Panel 5 starts')
            ->assertSee('1 speaker pitch waiting for a reply.')
            ->assertSee('Next session');
    }

    public function test_the_speaker_tracker_shows_what_each_speaker_is_missing(): void
    {
        $panel = $this->panel('founders-build-live', '2026-11-18 18:30:00');
        $bola = PanelSpeaker::create(['name' => 'Bola Naomi Soko', 'title' => 'Founder', 'bio' => str_repeat('Builds things. ', 5), 'linkedin_url' => 'https://linkedin.com/in/x']);
        $ayse = PanelSpeaker::create(['name' => 'Ayse Basak Cinar', 'title' => 'AI Strategist', 'bio' => 'B.']);
        $panel->speakers()->attach($bola->id, ['sort_order' => 1, 'topic' => 'Certificate Studio']);
        $panel->speakers()->attach($ayse->id, ['sort_order' => 2]);
        SessionPrompt::create(['panel_session_id' => $panel->id, 'panel_speaker_id' => $bola->id, 'title' => 'P', 'body' => 'B', 'sort_order' => 1]);

        $this->actingAs($this->admin)->get('/admin/speakers/tracker')
            ->assertOk()
            ->assertSee('Bola Naomi Soko')
            ->assertSee('1 prompt')
            ->assertSee('No prompts');

        $this->get('/admin/speakers/tracker?show=missing')->assertSee('Ayse Basak Cinar');

        // And the gap reaches the dashboard.
        $this->get('/admin/dashboard')->assertSee('No prompts from Ayse Basak Cinar for Founders Build Live yet.');
    }

    public function test_retention_groups_people_by_their_first_session(): void
    {
        $p1 = $this->panel('panel-1', '2026-06-01 18:30:00');
        $p2 = $this->panel('panel-2', '2026-08-01 18:30:00');
        $p3 = $this->panel('panel-3', '2026-10-01 18:30:00');

        // Panel 1 cohort: four people; two came to panel 2, one to panel 3.
        foreach (['a', 'b', 'c', 'd'] as $who) {
            $this->register("{$who}@example.org", $p1);
        }
        $this->register('a@example.org', $p2);
        $this->register('B@example.org', $p2);
        $this->register('a@example.org', $p3);
        // Panel 2 cohort: one newcomer.
        $this->register('e@example.org', $p2);
        // Imported, no session.
        $this->register('f@example.org', null, ['notes' => 'Imported from EmailOctopus']);
        PromptUnlock::create(['panel_session_id' => $p3->id, 'name' => 'C', 'email' => 'c@example.org']);

        $r = Retention::build();
        $first = $r['rows']->firstWhere('panel.id', $p1->id);

        $this->assertSame(4, $first['size']);
        $this->assertSame(50, $first['cells'][$p2->id]['pct']);
        $this->assertSame(25, $first['cells'][$p3->id]['pct']);
        $this->assertNull($first['cells'][$p1->id]);
        $this->assertSame(50, $first['returned']['pct']);
        $this->assertSame(25, $first['unlocked']['pct']);
        $this->assertSame(1, $r['imported']);
        $this->assertSame(5, $r['people']);
        $this->assertSame(2, $r['returners']);

        $this->actingAs($this->admin)->get('/admin/insights/audience')->assertOk()->assertSee('Retention by first session')->assertSee('50%');
    }

    public function test_funnels_filter_by_the_channel_that_brought_people(): void
    {
        $p1 = $this->panel('panel-1', '2026-06-01 18:30:00');
        $p2 = $this->panel('panel-2', '2026-08-01 18:30:00');
        $this->register('li1@example.org', $p1, ['utm_source' => 'linkedin']);
        $this->register('li1@example.org', $p2);
        $this->register('li2@example.org', $p1, ['utm_source' => 'linkedin']);
        $this->register('ig@example.org', $p1, ['utm_source' => 'instagram']);
        $this->register('old@example.org', null, ['notes' => 'Imported from EmailOctopus']);
        PromptUnlock::create(['panel_session_id' => $p1->id, 'name' => 'L', 'email' => 'li2@example.org', 'utm_source' => 'linkedin', 'opted_in' => true]);

        $all = Funnels::build('sessions', null);
        $this->assertSame(4, $all['steps'][0]['count']);
        $this->assertSame(3, $all['steps'][1]['count']);
        $this->assertSame(2, $all['channels']['LinkedIn']);
        $this->assertSame(1, $all['channels']['EmailOctopus import']);

        $linkedin = Funnels::build('sessions', 'LinkedIn');
        $this->assertSame([2, 2, 1, 1], array_slice(array_column($linkedin['steps'], 'count'), 0, 4));

        $prompts = Funnels::build('prompts', null);
        $this->assertSame(1, $prompts['steps'][0]['count']);
        $this->assertSame(1, $prompts['steps'][1]['count']);

        $this->actingAs($this->admin)->get('/admin/insights/funnels?channel=LinkedIn')
            ->assertOk()->assertSee('Sessions funnel: LinkedIn')->assertSee('Came back for another');
    }

    public function test_search_finds_a_person_across_tables_and_shows_everything_about_them(): void
    {
        $panel = $this->panel('panel-4', '2026-11-18 18:30:00');
        $this->register('rae.smith@example.org', $panel);
        PromptUnlock::create(['panel_session_id' => $panel->id, 'name' => 'Rae Smith', 'email' => 'Rae.Smith@example.org']);

        $json = $this->actingAs($this->admin)->getJson('/admin/search?q=rae')->assertOk()->json();
        $people = collect($json['groups'])->firstWhere('label', 'People');
        $this->assertCount(1, $people['items']);
        $this->assertStringContainsString('registered, prompts', $people['items'][0]['sub']);

        $this->get('/admin/search?q=panel')->assertOk()->assertSee('Panel 4');

        $this->get($people['items'][0]['url'])
            ->assertOk()
            ->assertSee('rae.smith@example.org')
            ->assertSee('Session registrations')
            ->assertSee('Panel 4');

        $this->get('/admin/people/'.rawurlencode('nobody@example.org'))->assertNotFound();
    }

    public function test_search_is_admin_only(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'learner']))->getJson('/admin/search?q=ra')->assertForbidden();
    }

    public function test_the_prompts_library_shows_titles_to_all_and_text_once_unlocked(): void
    {
        $panel = $this->panel('founders-build-live', '2026-11-18 18:30:00');
        $bola = PanelSpeaker::create(['name' => 'Bola Naomi Soko', 'title' => 'Founder', 'bio' => 'B.']);
        SessionPrompt::create([
            'panel_session_id' => $panel->id, 'panel_speaker_id' => $bola->id,
            'title' => 'Certificate Studio', 'body' => 'Make a certificate for [ATTENDEE NAME].', 'sort_order' => 1,
        ]);

        $this->get('/prompts')
            ->assertOk()
            ->assertSee('Certificate Studio')
            ->assertSee('Bola Naomi Soko')
            ->assertDontSee('Make a certificate for');

        // Unlocking from the library comes back to the library.
        $this->post('/sessions/founders-build-live/prompts', ['name' => 'Rae', 'email' => 'rae@example.org', 'return' => 'library'])
            ->assertRedirect(route('prompts.library').'#founders-build-live');

        $this->withCookie('sc_prompts', json_encode([$panel->id]))->get('/prompts')
            ->assertOk()
            ->assertSee('Make a certificate for [ATTENDEE NAME].')
            // The placeholder becomes a field to fill in before copying.
            ->assertSee('data-var="[ATTENDEE NAME]"', false);

        $this->assertStringContainsString('<loc>https://skillscoop.org/prompts</loc>', $this->get('/sitemap.xml')->getContent());
    }
}
