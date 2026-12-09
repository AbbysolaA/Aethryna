<?php

namespace Tests\Feature;

use App\Models\EmailSyncFailure;
use App\Models\User;
use App\Services\EmailOctopusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The last two open processes from the intake audit: contacts that do not
 * reach EmailOctopus are kept, flagged and retryable instead of only logged,
 * and the unused Resend webhook address is closed.
 */
class SyncAndWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.emailoctopus.key' => 'test-key', 'services.emailoctopus.list_id' => 'list-1']);
    }

    public function test_a_failed_sync_is_kept_once_per_address_and_shows_on_the_dashboard(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'SERVER_ERROR']], 500)]);

        $this->post('/waitlist', ['email' => 'Ada@Example.org'])->assertRedirect();
        app(EmailOctopusService::class)->subscribe('ada@example.org', [], ['prompts']);

        $failure = EmailSyncFailure::sole();
        $this->assertSame('ada@example.org', $failure->email);
        $this->assertSame(2, $failure->attempts);
        $this->assertSame(['waitlist', 'footer', 'prompts'], $failure->tags);
        $this->assertStringContainsString('HTTP 500', $failure->reason);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin/dashboard')->assertSee('1 person did not reach EmailOctopus.');
        $this->get('/admin/mailing-list-sync')->assertOk()->assertSee('ada@example.org');
    }

    public function test_retrying_adds_them_and_closes_the_failure(): void
    {
        EmailSyncFailure::create(['email' => 'ada@example.org', 'tags' => ['waitlist']]);
        Http::fake(['*' => Http::response(['id' => 'x'], 200)]);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post('/admin/mailing-list-sync/retry')->assertSessionHas('success');

        $this->assertNotNull(EmailSyncFailure::sole()->resolved_at);
        Http::assertSent(fn ($r) => $r['email_address'] === 'ada@example.org' && $r['tags'] === ['waitlist']);
        $this->get('/admin/dashboard')->assertDontSee('did not reach EmailOctopus');
    }

    public function test_an_existing_contact_is_not_a_failure(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'MEMBER_EXISTS_WITH_EMAIL_ADDRESS']], 409)]);

        $this->assertTrue(app(EmailOctopusService::class)->subscribe('ada@example.org'));
        $this->assertSame(0, EmailSyncFailure::count());
    }

    public function test_the_unused_resend_webhook_is_closed_without_a_secret(): void
    {
        config(['resend.webhook.secret' => null]);

        $this->postJson('/resend/webhook', ['type' => 'email.sent'])->assertNotFound();
    }

    public function test_the_resend_webhook_still_checks_signatures_when_a_secret_is_set(): void
    {
        config(['resend.webhook.secret' => 'whsec_'.base64_encode('secret')]);

        // Not closed by us: the package's own signature check rejects it.
        $status = $this->postJson('/resend/webhook', ['type' => 'email.sent'])->status();
        $this->assertNotSame(404, $status);
        $this->assertGreaterThanOrEqual(400, $status);
    }
}
