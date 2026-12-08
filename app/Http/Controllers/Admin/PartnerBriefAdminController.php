<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\PartnerBriefMessage;
use App\Models\PartnerBrief;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/**
 * Partner briefs, after the form: a board of where each one is (new, needs
 * an answer, ready to match, matched, declined), and a page per brief to
 * match it to a track and cohort, name who reviews the result, ask the
 * partner a question and keep a history of all of it.
 */
class PartnerBriefAdminController extends Controller
{
    public function index(Request $request)
    {
        $briefs = PartnerBrief::with('reviewer')->latest()->get();
        $track = $request->query('track');

        if ($track) {
            $briefs = $briefs->filter(fn ($b) => ($b->matched_track ?? $b->requested_track) === $track)->values();
        }

        return view('admin.briefs.index', [
            'columns' => PartnerBrief::STATUSES,
            'board'   => collect(PartnerBrief::STATUSES)->map(fn ($label, $status) => $briefs->where('status', $status)->values()),
            'tracks'  => PartnerBrief::tracks(),
            'track'   => $track,
            'total'   => PartnerBrief::count(),
        ]);
    }

    public function show(PartnerBrief $brief)
    {
        $brief->load(['notes.author', 'reviewer']);

        return view('admin.briefs.show', [
            'brief'     => $brief,
            'tracks'    => PartnerBrief::tracks(),
            'reviewers' => self::reviewers(),
            'cohorts'   => PartnerBrief::whereNotNull('cohort')->distinct()->orderBy('cohort')->pluck('cohort')
                ->push('Founding cohort, January 2027')->unique()->values(),
        ]);
    }

    public function update(Request $request, PartnerBrief $brief): RedirectResponse
    {
        $validated = $request->validate([
            'status'        => ['required', Rule::in(array_keys(PartnerBrief::STATUSES))],
            'matched_track' => ['nullable', 'string', 'max:255', 'required_if:status,matched'],
            'cohort'        => ['nullable', 'string', 'max:255'],
            'reviewer_id'   => ['nullable', Rule::exists('users', 'id'), 'required_if:status,matched'],
            'open_question' => ['nullable', 'string', 'max:2000', 'required_if:status,needs_answer'],
        ], [
            'matched_track.required_if' => 'Choose the track before marking the brief matched.',
            'reviewer_id.required_if'   => 'Choose who will review the result before marking the brief matched.',
            'open_question.required_if' => 'Write down the question that needs answering.',
        ]);

        // A record of what changed, in words, for the history.
        $changes = [];
        $before = $brief->only(array_keys($validated));
        $brief->fill($validated);

        foreach ($brief->getDirty() as $field => $value) {
            $changes[] = match ($field) {
                'status'        => 'Moved to '.PartnerBrief::STATUSES[$value].' (was '.(PartnerBrief::STATUSES[$before['status']] ?? $before['status']).')',
                'matched_track' => $value ? 'Track: '.$value : 'Track cleared',
                'cohort'        => $value ? 'Cohort: '.$value : 'Cohort cleared',
                'reviewer_id'   => $value ? 'Reviewer: '.User::find($value)?->name : 'Reviewer cleared',
                'open_question' => $value ? 'Open question: '.$value : 'Open question cleared',
                default         => null,
            };
        }

        if ($brief->isDirty('status')) {
            $brief->status_changed_at = now();
        }

        $brief->save();

        if ($changes = array_filter($changes)) {
            $brief->notes()->create(['user_id' => $request->user()->id, 'kind' => 'change', 'body' => implode("\n", $changes)]);
        }

        return redirect()->route('admin.briefs.show', $brief)->with('status', $changes ? 'Saved.' : 'Nothing changed.');
    }

    public function note(Request $request, PartnerBrief $brief): RedirectResponse
    {
        $validated = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $brief->notes()->create(['user_id' => $request->user()->id, 'kind' => 'note', 'body' => $validated['body']]);
        $brief->touch();

        return redirect()->route('admin.briefs.show', $brief)->with('status', 'Note added.');
    }

    /**
     * Email the partner, usually with the question holding the brief up.
     * Sent first, recorded only if it went, and a brief that was new or
     * ready moves to "Needs an answer" with the question written down.
     */
    public function message(Request $request, PartnerBrief $brief): RedirectResponse
    {
        $validated = $request->validate([
            'subject'  => ['required', 'string', 'max:150'],
            'message'  => ['required', 'string', 'max:5000'],
            'question' => ['nullable', 'boolean'],
        ]);

        try {
            Mail::to($brief->email)->send(new PartnerBriefMessage($brief, $validated['subject'], $validated['message']));
        } catch (\Throwable $e) {
            Log::error('Partner brief email failed', ['brief' => $brief->id, 'error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'The email did not send, so nothing was recorded. Try again in a moment.');
        }

        $brief->notes()->create([
            'user_id' => $request->user()->id,
            'kind'    => 'email',
            'subject' => $validated['subject'],
            'body'    => $validated['message'],
        ]);

        if (($validated['question'] ?? false) && in_array($brief->status, ['new', 'ready'], true)) {
            $brief->update([
                'status'            => 'needs_answer',
                'status_changed_at' => now(),
                'open_question'     => $brief->open_question ?: $validated['subject'],
            ]);
            $brief->notes()->create(['user_id' => $request->user()->id, 'kind' => 'change', 'body' => 'Moved to Needs an answer, waiting on '.$brief->contact_name]);
        }

        return redirect()->route('admin.briefs.show', $brief)
            ->with('status', 'Email sent to '.$brief->contact_name.'. It is recorded below, and a copy went to '.config('organisation.email').'.');
    }

    /** Staff who can review a matched brief's result: everyone but learners. */
    public static function reviewers()
    {
        return User::whereNotIn('role', ['user', 'learner'])->orderBy('name')->get(['id', 'name', 'role']);
    }
}
