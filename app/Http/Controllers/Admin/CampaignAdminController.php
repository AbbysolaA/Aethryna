<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CampaignRun;
use App\Support\Campaigns\Campaign;
use App\Support\Campaigns\Campaigns;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * The Campaigns page: every email that goes to many people, on one board,
 * with a preview, a test to yourself, and a send button, in place of
 * artisan commands over SSH.
 *
 * Pressing Send only records the decision; campaigns:send delivers a batch
 * a minute from the scheduler. No open-tracking pixels: results are what
 * people did afterwards, matched by their own address.
 */
class CampaignAdminController extends Controller
{
    public function index()
    {
        $campaigns = Campaigns::all();

        $columns = [
            'draft'   => ['Not ready', 'Something is missing before these can go.'],
            'ready'   => ['Ready to send', 'People in the bank have not had these yet.'],
            'sending' => ['Sending', 'Going out a batch a minute.'],
            'sent'    => ['Sent', 'Everyone in the bank has had these.'],
        ];

        $board = collect(array_keys($columns))->mapWithKeys(fn ($stage) => [
            $stage => $campaigns->filter(fn (Campaign $c) => $c->stage() === $stage)->values(),
        ]);

        return view('admin.campaigns.index', [
            'columns' => $columns,
            'board'   => $board,
            'totals'  => [
                'emails'  => $campaigns->sum(fn (Campaign $c) => $c->sentCount()),
                'waiting' => $board['ready']->sum(fn (Campaign $c) => $c->pendingCount()),
                'sending' => $board['sending']->count(),
            ],
        ]);
    }

    public function show(string $key)
    {
        $campaign = $this->campaign($key);

        return view('admin.campaigns.show', [
            'campaign' => $campaign,
            'pending'  => $campaign->pending(),
            'runs'     => $campaign->runs(),
            'perMinute'=> (int) config('campaigns.per_minute', 30),
        ]);
    }

    /** The email as it will look, for the preview pane. */
    public function preview(string $key)
    {
        $campaign = $this->campaign($key);

        return response($campaign->preview()->render())
            ->header('Content-Security-Policy', "default-src 'none'; img-src https: data:; style-src 'unsafe-inline' https:; font-src https:");
    }

    /** Send one copy to the signed-in admin. Records nothing. */
    public function test(Request $request, string $key)
    {
        $campaign = $this->campaign($key);
        $user = $request->user();

        try {
            Mail::to($user->email)->send($campaign->preview($user->name ?: 'there'));
        } catch (\Throwable $e) {
            Log::error('Campaign test email failed', ['campaign' => $key, 'error' => $e->getMessage()]);

            return back()->with('error', 'The test email could not be sent: '.$e->getMessage());
        }

        return back()->with('success', 'Test sent to '.$user->email.'. Check your inbox, and Promotions and Spam if it is not there in a few minutes.');
    }

    public function send(Request $request, string $key)
    {
        $campaign = $this->campaign($key);
        $count = $campaign->pendingCount();

        $request->validate([
            'confirm_count' => ['required', 'integer', 'in:'.$count],
        ], [
            'confirm_count.in' => 'Type '.$count.', the number of people this will email, to confirm.',
            'confirm_count.required' => 'Type '.$count.', the number of people this will email, to confirm.',
        ]);

        if ($blocker = $campaign->blocker()) {
            return back()->with('error', $blocker);
        }

        if ($campaign->activeRun()) {
            return back()->with('error', 'This campaign is already sending.');
        }

        if ($count === 0) {
            return back()->with('error', 'Everyone in the bank has already had this one.');
        }

        CampaignRun::create([
            'campaign_key' => $campaign->key(),
            'title'        => $campaign->title(),
            'status'       => 'queued',
            'total'        => $count,
            'started_by'   => $request->user()->id,
        ]);

        $minutes = (int) ceil($count / max(1, (int) config('campaigns.per_minute', 30)));

        return redirect()->route('admin.campaigns.show', $campaign->key())
            ->with('success', 'Sending to '.$count.' '.($count === 1 ? 'person' : 'people').'. It goes out a batch a minute, so allow about '.$minutes.' minute'.($minutes === 1 ? '' : 's').'.');
    }

    public function cancel(string $key)
    {
        $campaign = $this->campaign($key);

        if ($run = $campaign->activeRun()) {
            $run->update(['status' => 'cancelled', 'finished_at' => now()]);
        }

        return back()->with('success', 'Stopped. Anyone already emailed stays recorded; pressing Send again carries on with the rest.');
    }

    private function campaign(string $key): Campaign
    {
        return Campaigns::find($key) ?? abort(404);
    }
}
