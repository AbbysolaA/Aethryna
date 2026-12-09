<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailSyncFailure;
use App\Services\EmailOctopusService;
use Illuminate\Http\RedirectResponse;

/**
 * People who did not reach EmailOctopus, and a button to try them again.
 * Everyone listed is safe in the site's own records; this is only about
 * the copy of the list in EmailOctopus.
 */
class EmailSyncAdminController extends Controller
{
    public function index(EmailOctopusService $emailOctopus)
    {
        return view('admin.sync.index', [
            'failures'   => EmailSyncFailure::unresolved()->latest('updated_at')->get(),
            'resolved'   => EmailSyncFailure::whereNotNull('resolved_at')->latest('resolved_at')->take(10)->get(),
            'configured' => $emailOctopus->isConfigured(),
        ]);
    }

    public function retry(EmailOctopusService $emailOctopus): RedirectResponse
    {
        if (! $emailOctopus->isConfigured()) {
            return back()->with('error', 'EmailOctopus is not connected on this server, so there is nothing to retry against. Check EMAILOCTOPUS_API_KEY and EMAILOCTOPUS_LIST_ID in the .env file.');
        }

        [$ok, $failed] = $emailOctopus->retryFailures();

        return back()->with($failed ? 'error' : 'success', $failed
            ? $ok.' added. '.$failed.' still failing; the reason is shown against each.'
            : 'All '.$ok.' added to EmailOctopus.');
    }
}
