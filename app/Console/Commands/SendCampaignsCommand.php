<?php

namespace App\Console\Commands;

use App\Models\CampaignRun;
use App\Support\Campaigns\Campaigns;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Works through campaigns started from the admin page, a batch at a time.
 *
 * Runs every minute from the scheduler. Sending from the web request itself
 * would stop part way when the server's time limit hit, and 136 emails in
 * one burst is the pattern a mail host throttles; a batch a minute avoids
 * both. Each address is recorded before its email goes, as the commands do,
 * so a crash mid-batch never sends anyone a second copy.
 */
class SendCampaignsCommand extends Command
{
    protected $signature = 'campaigns:send {--batch= : Emails per run (default from config)}';

    protected $description = 'Send the next batch of any campaign started from the admin Campaigns page';

    public function handle(): int
    {
        $batch = (int) ($this->option('batch') ?: config('campaigns.per_minute', 30));

        $run = CampaignRun::active()->oldest('id')->first();

        if (! $run) {
            return self::SUCCESS;
        }

        $campaign = Campaigns::find($run->campaign_key);

        if (! $campaign || $campaign->blocker()) {
            $run->update(['status' => 'cancelled', 'finished_at' => now()]);
            $this->warn('Cancelled '.$run->title.': '.($campaign?->blocker() ?? 'the campaign no longer exists.'));

            return self::SUCCESS;
        }

        if ($run->status === 'queued') {
            $run->update(['status' => 'sending']);
        }

        foreach ($campaign->pending()->take($batch) as $recipient) {
            // A cancel pressed while this batch is going stops it here.
            if ($run->fresh()->status === 'cancelled') {
                return self::SUCCESS;
            }

            $campaign->record($recipient);

            try {
                Mail::to($recipient->email)->send($campaign->mailFor($recipient));
                $run->increment('sent');
            } catch (\Throwable $e) {
                $run->increment('failed');
                Log::error('Campaign email failed', [
                    'campaign'     => $run->campaign_key,
                    'registration' => $recipient->id,
                    'error'        => $e->getMessage(),
                ]);
            }
        }

        if ($campaign->fresh()->pending()->isEmpty()) {
            $run->update(['status' => 'done', 'finished_at' => now()]);
        }

        $this->info($run->title.': '.$run->sent.' sent, '.$run->failed.' failed, '.$run->status.'.');

        return self::SUCCESS;
    }
}
