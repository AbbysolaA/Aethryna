<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PanelSession;
use App\Models\SessionRegistration;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Who registered for which panel.
 *
 * Until now this could not be answered from the site at all: the
 * registration form wrote to an email and an EmailOctopus tag and nothing
 * else, so the only record lived outside the organisation and mixed every
 * panel together under one tag.
 */
class SessionRegistrationAdminController extends Controller
{
    /**
     * The list's filters, shared by the screen and the CSV: panel, offered
     * to speak, who they said they are, and where the link came from
     * (e.g. chatgpt.com, which is how many cohort enquirers arrive).
     */
    private static function filtered($query, Request $request)
    {
        $panelId = $request->query('panel');
        $joining = $request->query('joining');
        $source = $request->query('source');

        return $query
            ->when($panelId === 'none', fn ($q) => $q->whereNull('panel_session_id'))
            ->when($panelId && $panelId !== 'none', fn ($q) => $q->where('panel_session_id', $panelId))
            ->when($request->boolean('speakers'), fn ($q) => $q->wantsToSpeak())
            ->when(in_array($joining, ['attendee', 'learner', 'mentor', 'partner', 'curious'], true), fn ($q) => $q->where('interest_type', $joining))
            ->when($source, fn ($q) => $q->where('utm_source', $source));
    }

    public function index(Request $request): View
    {
        $panelId = $request->query('panel');

        $registrations = self::filtered(SessionRegistration::with('panelSession'), $request)
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return view('admin.registrations.index', [
            'registrations'  => $registrations,
            'panels'         => PanelSession::orderByDesc('sort_order')->get(),
            'selectedPanel'  => $panelId,
            'speakersOnly'   => $request->boolean('speakers'),
            'joining'        => $request->query('joining'),
            'source'         => $request->query('source'),
            'sources'        => SessionRegistration::whereNotNull('utm_source')->distinct()->orderBy('utm_source')->pluck('utm_source'),
            'totalCount'     => SessionRegistration::count(),
            'speakerCount'   => SessionRegistration::wantsToSpeak()->count(),

            // The number the ad campaigns are judged on: registrations, not
            // clicks. Counted within the current panel filter so "how many of
            // the Discovery Session's places did the ads fill" is one glance.
            'campaignCount'  => SessionRegistration::fromCampaign()
                ->when($panelId, fn ($q) => $q->where('panel_session_id', $panelId))
                ->count(),
        ]);
    }

    /**
     * Streamed rather than built in memory: this list only grows, and a CSV
     * download should not depend on how big it has got.
     */
    /**
     * Bank contacts from an EmailOctopus export, so registrations taken
     * before this screen existed live in the database like everyone since.
     * Keyed on email: an address already known anywhere is left untouched,
     * so re-importing the same file cannot duplicate or overwrite anyone.
     */
    public function import(Request $request): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'contacts' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'contacts.mimes' => 'Upload the CSV exactly as EmailOctopus exported it.',
        ]);

        $handle = fopen($request->file('contacts')->getRealPath(), 'r');
        $header = array_map(fn ($h) => strtolower(trim($h)), fgetcsv($handle) ?: []);

        $emailCol = array_search('email address', $header);
        $firstCol = array_search('first name', $header);
        $lastCol  = array_search('last name', $header);
        $dateCol  = array_search('created', $header);

        if ($emailCol === false) {
            fclose($handle);

            return back()->with('error', 'That file has no "Email address" column. Export the list from EmailOctopus as CSV and upload that file.');
        }

        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $email = strtolower(trim($row[$emailCol] ?? ''));

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped++;

                continue;
            }

            if (SessionRegistration::where('email', $email)->exists()) {
                $skipped++;

                continue;
            }

            $name = trim(($firstCol !== false ? ($row[$firstCol] ?? '') : '').' '.($lastCol !== false ? ($row[$lastCol] ?? '') : ''));

            $registration = SessionRegistration::create([
                'panel_session_id' => null,
                'name'             => $name ?: $email,
                'email'            => $email,
                'interest_type'    => 'curious',
                'notes'            => 'Imported from EmailOctopus',
            ]);

            // Keep the original signup date, so the bank reads honestly.
            if ($dateCol !== false && ! empty($row[$dateCol])) {
                try {
                    $registration->forceFill(['created_at' => \Illuminate\Support\Carbon::parse($row[$dateCol])])->save();
                } catch (\Throwable) {
                    // An unparseable date keeps the import time.
                }
            }

            $imported++;
        }

        fclose($handle);

        return back()->with('status', $imported.' contact'.($imported === 1 ? '' : 's').' banked, '.$skipped.' skipped (already known or not a valid address).');
    }

    public function export(Request $request): StreamedResponse
    {
        $panelId = $request->query('panel');
        $panel   = $panelId ? PanelSession::find($panelId) : null;

        $filename = 'skillscoop-registrations-'
            . ($panel ? \Illuminate\Support\Str::slug($panel->tagline) : 'all')
            . '.csv';

        $query = self::filtered(SessionRegistration::with('panelSession'), $request)
            ->oldest();

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');

            // The utm columns are raw values rather than the readable label so
            // a spreadsheet can pivot on source and campaign directly.
            fputcsv($out, [
                'Registered at', 'Panel', 'Name', 'Email',
                'Joining as', 'Heard about us', 'Wants to speak', 'Speaker topic',
                'UTM source', 'UTM medium', 'UTM campaign',
            ]);

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->created_at?->format('Y-m-d H:i'),
                        $r->panelSession?->tagline ?? '—',
                        $r->name,
                        $r->email,
                        $r->interestLabel(),
                        $r->referral_source,
                        $r->wants_to_speak ? 'Yes' : 'No',
                        $r->speaker_topic,
                        $r->utm_source,
                        $r->utm_medium,
                        $r->utm_campaign,
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
