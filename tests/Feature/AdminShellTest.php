<?php

namespace Tests\Feature;

use App\Models\PanelSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Admin screens as their own app: a sidebar of every destination the role
 * can reach, a top bar with search, and no public header or footer.
 */
class AdminShellTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_screens_render_inside_the_shell_not_the_public_site(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $html = $this->actingAs($admin)->get('/admin/registrations')->assertOk()->getContent();

        $this->assertStringContainsString('class="as-app"', $html);
        $this->assertStringContainsString('aria-label="Admin navigation"', $html);
        $this->assertStringContainsString('Search people, sessions, screens', $html);
        // The current screen is marked in the sidebar.
        $this->assertMatchesRegularExpression('#class="as-link is-current"[^>]*aria-current="page"\s*>\s*<i class="fas fa-clipboard-list"#', $html);
        // No public footer.
        $this->assertStringNotContainsString('Join our waitlist', $html);
    }

    public function test_the_sidebar_counts_what_is_waiting(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        \App\Models\SpeakerApplication::forceCreate(['name' => 'Pat', 'email' => 'p@example.org', 'status' => 'new', 'bio' => 'B', 'talk_title' => 'T', 'talk_summary' => 'S']);

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertSee('1 waiting');
    }

    public function test_a_narrow_role_sees_only_its_own_corner(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);

        $this->actingAs($editor)->get('/admin/posts')
            ->assertOk()
            ->assertSee('Blog posts')
            ->assertDontSee('Registrations')
            ->assertDontSee('Search people, sessions, screens');
    }

    public function test_the_shell_can_be_switched_off(): void
    {
        config(['admin.shell' => false]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin/registrations')
            ->assertOk()
            ->assertDontSee('class="as-app"', false)
            ->assertSee('Join our waitlist');
    }

    public function test_the_public_site_is_unchanged(): void
    {
        $this->get('/about')->assertOk()->assertDontSee('class="as-app"', false);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/about')->assertDontSee('class="as-app"', false);
    }

    public function test_the_dashboard_calendar_shows_sessions_and_can_change_month(): void
    {
        $this->travelTo('2026-12-07 12:00:00');
        PanelSession::create(['title' => 'P5', 'slug' => 'panel-5', 'tagline' => 'Data Live', 'description' => 'D', 'event_date' => '2026-12-16 18:30:00', 'status' => 'upcoming', 'sort_order' => 1]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertSee('December')->assertSee('Data Live');
        $this->get('/admin/dashboard?month=2027-01')->assertOk()->assertSee('January')->assertDontSee('title="Data Live"', false);
        $this->get('/admin/dashboard?month=nonsense')->assertOk()->assertSee('December');
    }
}
