<?php

namespace Tests\Feature;

use App\Mail\CohortInvite;
use App\Models\SessionRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * People looking for the programme were registering for the free sessions
 * instead, many sent there by AI assistants (utm_source=chatgpt.com). The
 * site now says where the application is, tells assistants the same, and
 * the Campaigns page can send the ones who already used the wrong form the
 * link to apply.
 */
class CohortEnquiryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->seed(\Database\Seeders\PathwaysSeeder::class);
    }

    public function test_the_sessions_form_points_programme_seekers_to_the_application(): void
    {
        $this->get('/sessions')->assertOk()
            ->assertSee('That is a separate application', false)
            ->assertSee(route('register'), false);
    }

    public function test_someone_just_curious_is_also_shown_the_way_to_apply(): void
    {
        $this->from('/sessions')->post('/sessions/register', [
            'name' => 'Cass C', 'email' => 'cass@example.org', 'interest_type' => 'curious',
        ])->assertSessionHas('cohort_hint', true);

        $r = SessionRegistration::sole();
        $this->assertStringContainsString('They chose &quot;Just curious&quot;', (new \App\Mail\SessionRegistrationReceived($r))->render());
    }

    public function test_a_learner_registering_for_sessions_is_shown_the_way_to_apply(): void
    {
        $this->from('/sessions')->post('/sessions/register', [
            'name' => 'Daria M', 'email' => 'daria@example.org', 'interest_type' => 'learner',
        ])->assertSessionHas('cohort_hint', true);

        $this->get('/sessions')->assertSee('apply for the founding cohort', false);
    }

    public function test_staff_are_told_a_learner_may_be_looking_for_the_programme(): void
    {
        $r = SessionRegistration::create(['name' => 'Daria M', 'email' => 'daria@example.org', 'interest_type' => 'learner', 'utm_source' => 'chatgpt.com']);

        $html = (new \App\Mail\SessionRegistrationReceived($r))->render();

        $this->assertStringContainsString('session updates (no session is scheduled yet)', $html);
        $this->assertStringContainsString('may be looking for the programme', $html);
        $this->assertSame('ChatGPT link', $r->attributionLabel());
    }

    public function test_llms_txt_says_how_to_apply_and_that_sessions_are_not_the_application(): void
    {
        $text = $this->get('/llms.txt')->assertOk()->getContent();

        $this->assertStringContainsString('## How to apply for the founding cohort', $text);
        $this->assertStringContainsString('https://skillscoop.org/register', $text);
        $this->assertStringContainsString('only for the free online talks', $text);
    }

    public function test_the_cohort_invite_reaches_learners_who_have_not_applied_once(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        SessionRegistration::create(['name' => 'Daria M', 'email' => 'daria@example.org', 'interest_type' => 'learner']);
        SessionRegistration::create(['name' => 'Applied Already', 'email' => 'applied@example.org', 'interest_type' => 'learner']);
        User::factory()->create(['email' => 'applied@example.org', 'role' => 'user']);
        SessionRegistration::create(['name' => 'Just Here', 'email' => 'attendee@example.org', 'interest_type' => 'attendee']);
        // Chose "Just curious" on the form: included.
        SessionRegistration::create(['name' => 'Cass Curious', 'email' => 'cass@example.org', 'interest_type' => 'curious', 'referral_source' => 'search_engine']);
        // Filed as curious by the site, never chose it: left out.
        SessionRegistration::create(['name' => 'Imp', 'email' => 'imp@example.org', 'interest_type' => 'curious', 'notes' => 'Imported from EmailOctopus']);
        // On the footer waitlist: included, with their own wording.
        SessionRegistration::create(['name' => '', 'email' => 'wait@example.org', 'interest_type' => 'curious', 'notes' => 'Joined the waitlist (website footer)']);
        SessionRegistration::create(['name' => 'Pro', 'email' => 'pro@example.org', 'interest_type' => 'curious', 'notes' => 'Asked for the prompts: Live Builds']);
        SessionRegistration::create(['name' => 'Disc', 'email' => 'disc@example.org', 'interest_type' => 'curious', 'referral_source' => 'Discovery Session page']);

        $this->actingAs($admin)->get('/admin/campaigns/cohort-invite')->assertOk()->assertSee('3 people to email');
        $this->get('/admin/dashboard')->assertSee('3 people showed interest in the programme (waitlist, or a learner or just curious on a sessions form) but have not applied.');

        $this->post('/admin/campaigns/cohort-invite/send', ['confirm_count' => 3]);
        $this->artisan('campaigns:send');

        Mail::assertSent(CohortInvite::class, fn ($m) => $m->hasTo('daria@example.org'));
        Mail::assertSent(CohortInvite::class, fn ($m) => $m->hasTo('cass@example.org'));
        Mail::assertSent(CohortInvite::class, fn ($m) => $m->hasTo('wait@example.org')
            && str_contains($m->render(), 'You joined the Skills Co-op waitlist')
            && ! str_contains($m->render(), 'You signed up on our website for The Skills Co-op Sessions'));
        Mail::assertSent(CohortInvite::class, 3);
        $this->assertStringContainsString('https://skillscoop.org/register?utm_source=email', (new CohortInvite('Daria'))->render());
    }

    public function test_someone_on_the_waitlist_table_but_filed_otherwise_is_still_reached(): void
    {
        \App\Models\WaitlistEntry::create(['email' => 'Both@Example.org', 'source' => 'footer']);
        SessionRegistration::create(['name' => 'Both Ways', 'email' => 'both@example.org', 'interest_type' => 'attendee']);

        $this->assertSame(['both@example.org'], (new \App\Support\Campaigns\CohortInviteCampaign())->pending()->pluck('email')->all());
    }

    public function test_registrations_can_be_filtered_by_who_they_are_and_where_they_came_from(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        SessionRegistration::create(['name' => 'Daria Chat', 'email' => 'daria@example.org', 'interest_type' => 'learner', 'utm_source' => 'chatgpt.com']);
        SessionRegistration::create(['name' => 'Linked Person', 'email' => 'li@example.org', 'interest_type' => 'attendee', 'utm_source' => 'linkedin']);

        $this->actingAs($admin)->get('/admin/registrations?source=chatgpt.com')->assertOk()->assertSee('Daria Chat')->assertDontSee('Linked Person');
        $this->get('/admin/registrations?joining=attendee')->assertSee('Linked Person')->assertDontSee('Daria Chat');

        $csv = $this->get('/admin/registrations/export?joining=learner&panel=none')->streamedContent();
        $this->assertStringContainsString('daria@example.org', $csv);
        $this->assertStringNotContainsString('li@example.org', $csv);
    }
}
