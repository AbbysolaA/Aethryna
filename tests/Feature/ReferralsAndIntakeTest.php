<?php

namespace Tests\Feature;

use App\Mail\ReferralMessage;
use App\Models\Referral;
use App\Models\SessionRegistration;
use App\Models\User;
use App\Models\WaitlistEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Three open processes closed:
 * referrals are followed up from an admin board instead of sitting unseen;
 * waitlist sign-ups join the contacts bank, so campaigns reach them;
 * and the session registration and waitlist forms are protected from bots.
 */
class ReferralsAndIntakeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->travelTo('2026-12-08 10:00:00');
        $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Abisola Areola']);
    }

    private function referral(array $overrides = []): Referral
    {
        return Referral::create(array_merge([
            'referrer_name' => 'Pat Worker', 'referrer_email' => 'pat@council.example.org', 'referrer_organisation' => 'Wirral Council',
            'referred_first_name' => 'Jamie', 'referred_contact' => 'jamie@example.org', 'cohort' => 'neet',
            'context' => 'Keen on design, left college last year.', 'consent_confirmed' => true,
            'status' => 'new', 'status_changed_at' => now(),
        ], $overrides));
    }

    public function test_a_new_referral_lands_on_the_board_and_links_from_the_email(): void
    {
        $this->post('/refer', [
            'referrer_name' => 'Pat Worker', 'referrer_email' => 'pat@council.example.org',
            'referred_first_name' => 'Jamie', 'referred_contact' => 'jamie@example.org',
            'consent_confirmed' => '1', 'cohort' => 'neet',
        ])->assertRedirect(route('referral.thanks'));

        $referral = Referral::sole();
        $this->assertSame('new', $referral->status);
        Mail::assertSent(\App\Mail\ReferralReceived::class, fn ($m) => str_contains($m->render(), 'https://skillscoop.org/admin/referrals/'.$referral->id));

        $this->actingAs($this->admin)->get('/admin/referrals')->assertOk()->assertSee('Jamie')->assertSee('Nobody assigned');
    }

    public function test_only_admins_reach_referrals(): void
    {
        $r = $this->referral();
        $this->actingAs(User::factory()->create(['role' => 'editor']))->get('/admin/referrals')->assertForbidden();
        $this->get('/admin/referrals/'.$r->id)->assertForbidden();
    }

    public function test_following_up_is_recorded_and_closing_needs_a_reason(): void
    {
        $r = $this->referral();
        $coach = User::factory()->create(['role' => 'coach', 'name' => 'Kay Mensah']);

        $this->actingAs($this->admin)->patch('/admin/referrals/'.$r->id, [
            'status' => 'contacted', 'assigned_to' => $coach->id, 'next_step' => 'Call Tuesday', 'follow_up_on' => '2026-12-15',
        ])->assertRedirect();

        $r->refresh();
        $this->assertSame('contacted', $r->status);
        $this->assertStringContainsString('Assigned to Kay Mensah', $r->notes()->value('body'));

        $this->patch('/admin/referrals/'.$r->id, ['status' => 'closed'])->assertSessionHasErrors('outcome');
        $this->patch('/admin/referrals/'.$r->id, ['status' => 'closed', 'outcome' => 'not_ready'])->assertRedirect();
        $this->assertSame('not_ready', $r->fresh()->outcome);
    }

    public function test_emailing_the_person_referred_needs_consent_and_moves_it_to_contacted(): void
    {
        $r = $this->referral();

        $this->actingAs($this->admin)->post('/admin/referrals/'.$r->id.'/message', [
            'to' => 'person', 'subject' => 'Hello from Skills Co-op', 'message' => 'Hi Jamie,',
        ])->assertRedirect();

        Mail::assertSent(ReferralMessage::class, fn ($m) => $m->hasTo('jamie@example.org'));
        $this->assertSame('contacted', $r->fresh()->status);

        // No consent: no email to the person, only to the referrer.
        $noConsent = $this->referral(['referred_first_name' => 'Ali', 'referred_contact' => null, 'consent_confirmed' => false]);
        $this->post('/admin/referrals/'.$noConsent->id.'/message', ['to' => 'person', 'subject' => 'S', 'message' => 'M'])
            ->assertSessionHas('error');
        Mail::assertSent(ReferralMessage::class, 1);
    }

    public function test_overdue_referrals_reach_the_dashboard_by_name(): void
    {
        $this->referral(['status' => 'contacted', 'follow_up_on' => '2026-12-01', 'assigned_to' => $this->admin->id]);
        $this->referral(['referred_first_name' => 'Sam']);

        $this->actingAs($this->admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Follow-up with Jamie (referral) was due 1 Dec.')
            ->assertSee('1 referral has nobody following up.');
    }

    public function test_personal_details_can_be_removed_once_closed(): void
    {
        $r = $this->referral();

        $this->actingAs($this->admin)->post('/admin/referrals/'.$r->id.'/remove-details')->assertStatus(422);

        $r->update(['status' => 'closed', 'outcome' => 'signposted']);
        $this->post('/admin/referrals/'.$r->id.'/remove-details')->assertRedirect();

        $r->refresh();
        $this->assertNull($r->referred_contact);
        $this->assertNull($r->context);
        $this->assertNotNull($r->details_removed_at);
        $this->assertSame('Jamie', $r->referred_first_name);
    }

    public function test_referrers_and_referred_people_are_findable(): void
    {
        $this->referral();

        $json = $this->actingAs($this->admin)->getJson('/admin/search?q=jamie')->json();
        $this->assertStringContainsString('referred', collect($json['groups'])->firstWhere('label', 'People')['items'][0]['sub']);
        $this->get('/admin/people/'.rawurlencode('pat@council.example.org'))->assertOk()->assertSee('Referred Jamie');
    }

    public function test_a_waitlist_sign_up_joins_the_contacts_bank_once(): void
    {
        $this->post('/waitlist', ['email' => 'New@Example.org'])->assertRedirect();
        $this->post('/waitlist', ['email' => 'new@example.org']);

        $this->assertSame(1, WaitlistEntry::count());
        $bank = SessionRegistration::where('email', 'new@example.org')->sole();
        $this->assertSame('Joined the waitlist (website footer)', $bank->notes);
        $this->assertNull($bank->panel_session_id);
        $this->assertNotNull($bank->consented_at);

        // So campaigns now reach them.
        $this->assertTrue((new \App\Support\Campaigns\SpeakerInviteCampaign())->pendingCount() === 0);
        $this->assertSame('Website waitlist', \App\Support\Insights\Funnels::registrationChannel($bank));
    }

    public function test_bots_are_turned_away_from_the_waitlist_and_session_forms(): void
    {
        $this->post('/waitlist', ['email' => 'bot@example.org', 'wl_reference' => 'x'])->assertRedirect();
        $this->assertSame(0, WaitlistEntry::count());
        $this->assertSame(0, SessionRegistration::count());

        $this->post('/sessions/register', [
            'name' => 'Bot', 'email' => 'victim@example.org', 'interest_type' => 'attendee', 'sr_reference' => 'x',
        ])->assertRedirect();
        $this->assertSame(0, SessionRegistration::count());
        Mail::assertNothingSent();
    }

    public function test_the_session_form_is_rate_limited(): void
    {
        foreach (range(1, 10) as $i) {
            $this->post('/sessions/register', ['name' => "P{$i}", 'email' => "p{$i}@example.org", 'interest_type' => 'attendee']);
        }

        $this->post('/sessions/register', ['name' => 'P11', 'email' => 'p11@example.org', 'interest_type' => 'attendee'])
            ->assertStatus(429);
    }

    public function test_existing_waitlist_entries_are_brought_into_the_bank(): void
    {
        WaitlistEntry::create(['email' => 'old@example.org', 'source' => 'footer']);
        SessionRegistration::create(['name' => 'Known', 'email' => 'known@example.org', 'interest_type' => 'attendee']);
        WaitlistEntry::create(['email' => 'Known@example.org', 'source' => 'footer']);

        (require database_path('migrations/2026_12_08_100002_copy_waitlist_into_contacts_bank.php'))->up();

        $this->assertSame(1, SessionRegistration::where('email', 'old@example.org')->count());
        $this->assertSame(1, SessionRegistration::whereRaw('lower(email) = ?', ['known@example.org'])->count());
    }
}
