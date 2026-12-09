<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ReferralMessage;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/**
 * Referrals from /refer, followed up: a board of New, Contacted, Enrolled
 * and Closed, and a page per referral to assign it, record the next step
 * and when to follow up, email the referrer or (with consent) the person
 * referred, and close it with a reason. Once closed, the referred person's
 * contact details can be removed, keeping only what the record needs.
 */
class ReferralAdminController extends Controller
{
    public function index(Request $request)
    {
        $referrals = Referral::with('assignee')->latest()->get();
        $cohort = $request->query('cohort');

        if ($cohort && isset(Referral::COHORTS[$cohort])) {
            $referrals = $referrals->where('cohort', $cohort)->values();
        } else {
            $cohort = null;
        }

        return view('admin.referrals.index', [
            'columns'  => Referral::STATUSES,
            'board'    => collect(Referral::STATUSES)->map(fn ($l, $s) => $referrals->where('status', $s)->values()),
            'cohorts'  => Referral::COHORTS,
            'cohort'   => $cohort,
            'total'    => Referral::count(),
            'overdue'  => Referral::open()->get()->filter->isOverdue()->count(),
        ]);
    }

    public function show(Referral $referral)
    {
        $referral->load(['notes.author', 'assignee']);

        return view('admin.referrals.show', [
            'referral' => $referral,
            'staff'    => PartnerBriefAdminController::reviewers(),
        ]);
    }

    public function update(Request $request, Referral $referral): RedirectResponse
    {
        $validated = $request->validate([
            'status'       => ['required', Rule::in(array_keys(Referral::STATUSES))],
            'assigned_to'  => ['nullable', Rule::exists('users', 'id')],
            'next_step'    => ['nullable', 'string', 'max:2000'],
            'follow_up_on' => ['nullable', 'date'],
            'outcome'      => ['nullable', Rule::in(array_keys(Referral::OUTCOMES)), 'required_if:status,closed'],
        ], [
            'outcome.required_if' => 'Say why the referral is closing.',
        ]);

        if ($validated['status'] !== 'closed') {
            $validated['outcome'] = null;
        }

        $before = $referral->only(array_keys($validated));
        $referral->fill($validated);
        $changes = [];

        foreach ($referral->getDirty() as $field => $value) {
            $changes[] = match ($field) {
                'status'       => 'Moved to '.Referral::STATUSES[$value].' (was '.(Referral::STATUSES[$before['status']] ?? $before['status']).')',
                'assigned_to'  => $value ? 'Assigned to '.User::find($value)?->name : 'Unassigned',
                'next_step'    => $value ? 'Next step: '.$value : 'Next step cleared',
                'follow_up_on' => $value ? 'Follow up on '.\Illuminate\Support\Carbon::parse($value)->format('j M Y') : 'Follow-up date cleared',
                'outcome'      => $value ? 'Reason: '.Referral::OUTCOMES[$value] : null,
                default        => null,
            };
        }

        if ($referral->isDirty('status')) {
            $referral->status_changed_at = now();
        }

        $referral->save();

        if ($changes = array_filter($changes)) {
            $referral->notes()->create(['user_id' => $request->user()->id, 'kind' => 'change', 'body' => implode("\n", $changes)]);
        }

        return redirect()->route('admin.referrals.show', $referral)->with('status', $changes ? 'Saved.' : 'Nothing changed.');
    }

    public function note(Request $request, Referral $referral): RedirectResponse
    {
        $validated = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $referral->notes()->create(['user_id' => $request->user()->id, 'kind' => 'note', 'body' => $validated['body']]);
        $referral->touch();

        return redirect()->route('admin.referrals.show', $referral)->with('status', 'Note added.');
    }

    /**
     * Email the referrer, or the person referred when they gave an email and
     * consent. Sent first, recorded only if it went. Writing to the person
     * referred moves a new referral to Contacted.
     */
    public function message(Request $request, Referral $referral): RedirectResponse
    {
        $validated = $request->validate([
            'to'      => ['required', Rule::in(['referrer', 'person'])],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $address = $validated['to'] === 'referrer' ? $referral->referrer_email : $referral->referredEmail();

        if (! $address) {
            return back()->withInput()->with('error', 'There is no email address we may use for '.$referral->referred_first_name.'.');
        }

        try {
            Mail::to($address)->send(new ReferralMessage($referral, $validated['to'], $validated['subject'], $validated['message']));
        } catch (\Throwable $e) {
            Log::error('Referral email failed', ['referral' => $referral->id, 'error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'The email did not send, so nothing was recorded. Try again in a moment.');
        }

        $who = $validated['to'] === 'referrer' ? $referral->referrer_name : $referral->referred_first_name;

        $referral->notes()->create([
            'user_id' => $request->user()->id,
            'kind'    => 'email',
            'subject' => 'To '.$who.': '.$validated['subject'],
            'body'    => $validated['message'],
        ]);

        if ($validated['to'] === 'person' && $referral->status === 'new') {
            $referral->update(['status' => 'contacted', 'status_changed_at' => now()]);
            $referral->notes()->create(['user_id' => $request->user()->id, 'kind' => 'change', 'body' => 'Moved to Contacted (was New)']);
        }

        return redirect()->route('admin.referrals.show', $referral)->with('status', 'Email sent to '.$who.'. It is recorded below.');
    }

    /**
     * Data minimisation: once a referral is closed, the referred person's
     * contact details and the referrer's description of them are no longer
     * needed. The record keeps its dates, stage and reason.
     */
    public function removeDetails(Request $request, Referral $referral): RedirectResponse
    {
        abort_unless(in_array($referral->status, ['closed', 'enrolled'], true), 422, 'Close the referral first.');

        $referral->forceFill([
            'referred_contact'   => null,
            'context'            => null,
            'details_removed_at' => now(),
        ])->save();

        $referral->notes()->create([
            'user_id' => $request->user()->id,
            'kind'    => 'change',
            'body'    => 'Removed '.$referral->referred_first_name.'\'s contact details and the referral notes about them.',
        ]);

        return redirect()->route('admin.referrals.show', $referral)->with('status', 'Personal details removed.');
    }
}
