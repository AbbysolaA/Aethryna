<?php

namespace Tests\Feature;

use App\Mail\PanelRecap;
use App\Mail\PromptsAvailable;
use App\Mail\SpeakerPitchInvite;
use App\Models\BroadcastSend;
use App\Models\CampaignRun;
use App\Models\PanelRecapSend;
use App\Models\PanelSession;
use App\Models\PromptUnlock;
use App\Models\SessionPrompt;
use App\Models\SessionRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The Campaigns page: the recap, prompts and speaker-invite emails sent
 * from the admin instead of over SSH, sharing one history with the
 * artisan commands so nobody is emailed twice either way.
 */
class CampaignsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->travelTo('2026-12-07 12:00:00');
        $this->admin = User::factory()->create(['role' => 'admin', 'email' => 'abisola@example.org']);
    }

    private function panel(array $overrides = []): PanelSession
    {
        return PanelSession::create(array_merge([
            'title' => 'P4b', 'slug' => 'founders-build-live', 'tagline' => 'Vibe Coding: Founders Build Live',
            'description' => 'D', 'event_date' => '2026-11-18 18:30:00', 'status' => 'past', 'sort_order' => 5,
            'recording_url' => 'https://streamyard.com/e/aw3455fycpkx',
        ], $overrides));
    }

    private function bank(int $n): void
    {
        foreach (range(1, $n) as $i) {
            SessionRegistration::create(['name' => "Person {$i}", 'email' => "person{$i}@example.org", 'interest_type' => 'attendee']);
        }
    }

    public function test_the_board_sorts_campaigns_into_their_stages(): void
    {
        $this->panel();
        $this->bank(3);

        $this->actingAs($this->admin)->get('/admin/campaigns')
            ->assertOk()
            ->assertSee('Watch it back: Vibe Coding: Founders Build Live')
            ->assertSee('Ready to send')
            // No prompts yet, so the prompts email waits in Not ready, saying why.
            ->assertSee('Add the prompts to the panel first');
    }

    public function test_only_admins_can_reach_it(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'learner']))->get('/admin/campaigns')->assertForbidden();
    }

    public function test_the_preview_renders_the_real_email(): void
    {
        $this->panel();

        $this->actingAs($this->admin)->get('/admin/campaigns/recap-founders-build-live/preview')
            ->assertOk()
            ->assertSee('streamyard.com/e/aw3455fycpkx', false);
    }

    public function test_a_test_send_goes_only_to_the_admin_and_records_nothing(): void
    {
        $this->panel();
        $this->bank(2);

        $this->actingAs($this->admin)->post('/admin/campaigns/recap-founders-build-live/test')->assertRedirect();

        Mail::assertSent(PanelRecap::class, 1);
        Mail::assertSent(PanelRecap::class, fn ($m) => $m->hasTo('abisola@example.org'));
        $this->assertSame(0, PanelRecapSend::count());
    }

    public function test_sending_needs_the_count_typed_and_then_goes_out_in_batches(): void
    {
        $this->panel();
        $this->bank(5);

        $this->actingAs($this->admin)->post('/admin/campaigns/recap-founders-build-live/send', ['confirm_count' => 4])
            ->assertSessionHasErrors('confirm_count');
        $this->assertSame(0, CampaignRun::count());

        $this->post('/admin/campaigns/recap-founders-build-live/send', ['confirm_count' => 5])->assertRedirect();
        $this->assertSame('queued', CampaignRun::first()->status);
        Mail::assertNothingSent();

        $this->artisan('campaigns:send', ['--batch' => 2])->assertSuccessful();
        Mail::assertSent(PanelRecap::class, 2);
        $this->assertSame('sending', CampaignRun::first()->status);

        $this->artisan('campaigns:send', ['--batch' => 2]);
        $this->artisan('campaigns:send', ['--batch' => 2]);

        Mail::assertSent(PanelRecap::class, 5);
        $run = CampaignRun::first();
        $this->assertSame('done', $run->status);
        $this->assertSame(5, $run->sent);
        $this->assertSame(5, PanelRecapSend::count());
    }

    public function test_people_the_command_already_emailed_are_skipped(): void
    {
        $panel = $this->panel();
        $this->bank(3);
        PanelRecapSend::create(['panel_session_id' => $panel->id, 'email' => 'person1@example.org']);
        // A combined prompts email from the command covers this session too.
        SessionPrompt::create(['panel_session_id' => $panel->id, 'title' => 'P', 'body' => 'B', 'sort_order' => 1]);
        BroadcastSend::create(['broadcast' => 'prompts:panel-4+founders-build-live', 'email' => 'person2@example.org']);

        $this->actingAs($this->admin)->get('/admin/campaigns/recap-founders-build-live')->assertSee('2 people to email');
        $this->get('/admin/campaigns/prompts-founders-build-live')->assertSee('2 people to email');

        $this->post('/admin/campaigns/prompts-founders-build-live/send', ['confirm_count' => 2]);
        $this->artisan('campaigns:send');

        Mail::assertSent(PromptsAvailable::class, 2);
        Mail::assertNotSent(PromptsAvailable::class, fn ($m) => $m->hasTo('person2@example.org'));
    }

    public function test_a_campaign_with_something_missing_cannot_be_sent(): void
    {
        $this->panel(['recording_url' => null]);
        $this->bank(2);

        $this->actingAs($this->admin)->post('/admin/campaigns/recap-founders-build-live/send', ['confirm_count' => 2])
            ->assertSessionHas('error');
        $this->assertSame(0, CampaignRun::count());
    }

    public function test_stopping_a_send_part_way(): void
    {
        $this->panel();
        $this->bank(4);

        $this->actingAs($this->admin)->post('/admin/campaigns/recap-founders-build-live/send', ['confirm_count' => 4]);
        $this->artisan('campaigns:send', ['--batch' => 1]);
        $this->post('/admin/campaigns/recap-founders-build-live/cancel');
        $this->artisan('campaigns:send', ['--batch' => 1]);

        Mail::assertSent(PanelRecap::class, 1);
        $this->assertSame('cancelled', CampaignRun::first()->status);
        // The rest are still waiting, for a later Send.
        $this->get('/admin/campaigns/recap-founders-build-live')->assertSee('3 people to email');
    }

    public function test_the_speaker_invite_reaches_only_unfollowed_offers(): void
    {
        SessionRegistration::create(['name' => 'Ada', 'email' => 'ada@example.org', 'interest_type' => 'attendee', 'wants_to_speak' => true, 'speaker_topic' => 'Data']);
        SessionRegistration::create(['name' => 'Bo', 'email' => 'bo@example.org', 'interest_type' => 'attendee', 'wants_to_speak' => true, 'speaker_invite_sent_at' => now()]);
        SessionRegistration::create(['name' => 'Cy', 'email' => 'cy@example.org', 'interest_type' => 'attendee']);

        $this->actingAs($this->admin)->post('/admin/campaigns/speaker-invite/send', ['confirm_count' => 1]);
        $this->artisan('campaigns:send');

        Mail::assertSent(SpeakerPitchInvite::class, 1);
        Mail::assertSent(SpeakerPitchInvite::class, fn ($m) => $m->hasTo('ada@example.org'));
        $this->assertNotNull(SessionRegistration::where('email', 'ada@example.org')->value('speaker_invite_sent_at'));
    }

    public function test_results_count_what_recipients_did_afterwards(): void
    {
        $panel = $this->panel();
        $this->bank(3);

        $this->actingAs($this->admin)->post('/admin/campaigns/recap-founders-build-live/send', ['confirm_count' => 3]);
        $this->artisan('campaigns:send');

        $this->travel(1)->hour();
        PromptUnlock::create(['panel_session_id' => $panel->id, 'name' => 'P1', 'email' => 'person1@example.org']);
        PromptUnlock::create(['panel_session_id' => $panel->id, 'name' => 'X', 'email' => 'stranger@example.org']);

        $this->get('/admin/campaigns/recap-founders-build-live')->assertOk()->assertSeeInOrder(['1', 'unlocked prompts']);
        $campaign = \App\Support\Campaigns\Campaigns::find('recap-founders-build-live');
        $this->assertSame(1, $campaign->responses()['unlocked']);
    }

    public function test_email_links_back_to_the_site_carry_the_campaign_tag(): void
    {
        $panel = $this->panel();
        SessionPrompt::create(['panel_session_id' => $panel->id, 'title' => 'P', 'body' => 'B', 'sort_order' => 1]);

        $html = (new PromptsAvailable(collect([$panel]), 'Ada'))->render();

        $this->assertStringContainsString('sessions/founders-build-live?utm_source=email&amp;utm_medium=email&amp;utm_campaign=prompts-founders-build-live#prompts', $html);
    }
}
