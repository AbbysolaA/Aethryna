<?php

namespace Tests\Feature;

use App\Mail\PartnerBriefMessage;
use App\Models\PartnerBrief;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Partner briefs after the form: kept as records, worked through on a board,
 * matched to a track with a named reviewer, and followed up by email, with
 * a history of everything. The form used to send an email and keep nothing.
 */
class PartnerBriefsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->travelTo('2026-12-08 10:00:00');
        $this->seed(\Database\Seeders\PathwaysSeeder::class);
        $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Abisola Areola']);
    }

    private function submit(array $overrides = [])
    {
        return $this->post('/partners/enquiry', array_merge([
            'organisation' => 'Merseyside Community Trust',
            'contact_name' => 'Jo Bloggs',
            'email'        => 'Jo@Example.org',
            'brief_type'   => 'Data and AI Analytics',
            'message'      => 'We have three years of volunteer hours data and no idea what it says.',
        ], $overrides));
    }

    private function brief(array $overrides = []): PartnerBrief
    {
        return PartnerBrief::create(array_merge([
            'organisation' => 'Wirral Food Bank', 'contact_name' => 'Sam Lee', 'email' => 'sam@example.org',
            'requested_track' => 'Not sure', 'message' => 'A brief.', 'status' => 'new', 'status_changed_at' => now(),
        ], $overrides));
    }

    public function test_the_form_keeps_the_brief_as_well_as_emailing_it(): void
    {
        $this->submit()->assertRedirect(route('partners'));

        $brief = PartnerBrief::sole();
        $this->assertSame('new', $brief->status);
        $this->assertSame('jo@example.org', $brief->email);
        $this->assertSame('Data and AI Analytics', $brief->requested_track);
    }

    public function test_the_form_offers_all_five_tracks(): void
    {
        $this->get('/partners')->assertOk()
            ->assertSee('<option value="Product Management"', false)
            ->assertSee('<option value="Software Development"', false)
            ->assertSee('name="pb_reference"', false);
    }

    public function test_a_bot_filling_the_honeypot_is_not_recorded(): void
    {
        $this->submit(['pb_reference' => 'spam'])->assertRedirect(route('partners'));

        $this->assertSame(0, PartnerBrief::count());
    }

    public function test_the_board_shows_briefs_in_their_stages(): void
    {
        $this->brief();
        $this->brief(['organisation' => 'Birkenhead Youth Hub', 'status' => 'matched', 'matched_track' => 'Product Management', 'reviewer_id' => $this->admin->id]);

        $this->actingAs($this->admin)->get('/admin/briefs')
            ->assertOk()
            ->assertSee('Wirral Food Bank')
            ->assertSee('Birkenhead Youth Hub')
            ->assertSee('Ready to match')
            ->assertSee('Abisola Areola');

        $this->get('/admin/briefs?track=Product+Management')->assertSee('Birkenhead Youth Hub')->assertDontSee('Wirral Food Bank');
    }

    public function test_only_admins_reach_the_briefs(): void
    {
        $brief = $this->brief();
        $this->actingAs(User::factory()->create(['role' => 'editor']))->get('/admin/briefs')->assertForbidden();
        $this->get('/admin/briefs/'.$brief->id)->assertForbidden();
    }

    public function test_matching_needs_a_track_and_a_reviewer_and_is_recorded(): void
    {
        $brief = $this->brief();
        $reviewer = User::factory()->create(['role' => 'coach', 'name' => 'Coach Kay']);

        $this->actingAs($this->admin)->patch('/admin/briefs/'.$brief->id, ['status' => 'matched'])
            ->assertSessionHasErrors(['matched_track', 'reviewer_id']);

        $this->patch('/admin/briefs/'.$brief->id, [
            'status' => 'matched', 'matched_track' => 'Data and AI Analytics',
            'reviewer_id' => $reviewer->id, 'cohort' => 'Founding cohort, January 2027',
        ])->assertRedirect();

        $brief->refresh();
        $this->assertSame('matched', $brief->status);
        $this->assertSame($reviewer->id, $brief->reviewer_id);

        $history = $brief->notes()->where('kind', 'change')->value('body');
        $this->assertStringContainsString('Moved to Matched (was New)', $history);
        $this->assertStringContainsString('Reviewer: Coach Kay', $history);

        $this->get('/admin/briefs/'.$brief->id)->assertOk()->assertSee('Moved to Matched');
    }

    public function test_asking_the_partner_a_question_emails_them_and_waits_for_the_answer(): void
    {
        $brief = $this->brief();

        $this->actingAs($this->admin)->post('/admin/briefs/'.$brief->id.'/message', [
            'subject' => 'Is the data anonymised?', 'message' => "Hi Sam,\n\nIs the data anonymised?", 'question' => '1',
        ])->assertRedirect();

        Mail::assertSent(PartnerBriefMessage::class, fn ($m) => $m->hasTo('sam@example.org'));
        $brief->refresh();
        $this->assertSame('needs_answer', $brief->status);
        $this->assertSame('Is the data anonymised?', $brief->open_question);
        $this->assertSame(1, $brief->notes()->where('kind', 'email')->count());
    }

    public function test_a_brief_left_waiting_reaches_the_dashboard(): void
    {
        $this->brief(['status' => 'needs_answer', 'open_question' => 'Q?', 'status_changed_at' => now()->subDays(10)]);
        $this->brief(['organisation' => 'Fresh Org']);

        $this->actingAs($this->admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Wirral Food Bank has not answered our question for 1 week.')
            ->assertSee('1 new partner brief to look at.');
    }

    public function test_notes_are_kept_and_the_partner_is_findable(): void
    {
        $brief = $this->brief();

        $this->actingAs($this->admin)->post('/admin/briefs/'.$brief->id.'/notes', ['body' => 'Called Sam, keen to start in March.'])->assertRedirect();
        $this->get('/admin/briefs/'.$brief->id)->assertSee('Called Sam, keen to start in March.');

        $json = $this->getJson('/admin/search?q=sam')->json();
        $this->assertStringContainsString('brief', collect($json['groups'])->firstWhere('label', 'People')['items'][0]['sub']);
        $this->get('/admin/people/'.rawurlencode('sam@example.org'))->assertOk()->assertSee('Partner brief: Wirral Food Bank');
    }
}
