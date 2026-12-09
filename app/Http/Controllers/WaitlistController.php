<?php

namespace App\Http\Controllers;

use App\Models\SessionRegistration;
use App\Models\WaitlistEntry;
use App\Services\EmailOctopusService;
use Illuminate\Http\Request;

class WaitlistController extends Controller
{
    /** How a waitlist sign-up is labelled in the contacts bank. */
    public const BANK_NOTE = 'Joined the waitlist (website footer)';

    public function __construct(protected EmailOctopusService $emailOctopus)
    {
    }

    /**
     * Store a new waitlist entry (from footer newsletter form).
     */
    public function store(Request $request)
    {
        // Same honeypot convention as the other public forms: a silent
        // "thanks" so a bot learns nothing.
        if ($request->filled('wl_reference')) {
            \Illuminate\Support\Facades\Log::info('Waitlist honeypot triggered', ['ip' => $request->ip()]);

            return redirect()->back()->with('waitlist_success', 'You\'re on the list! We\'ll keep you updated.');
        }

        $validated = $request->validate([
            'email' => 'required|email|max:255',
        ]);

        $email = strtolower(trim($validated['email']));

        if (! WaitlistEntry::whereRaw('lower(email) = ?', [$email])->exists()) {
            WaitlistEntry::create([
                'email' => $email,
                'source' => 'footer',
            ]);
        }

        // Into the contacts bank too. The waitlist used to live only here and
        // in EmailOctopus, so the admin never showed these people and the
        // Campaigns page (recaps, prompts emails) never reached them.
        if (! SessionRegistration::whereRaw('lower(email) = ?', [$email])->exists()) {
            SessionRegistration::create(\App\Http\Middleware\CaptureUtmAttribution::forRegistration($request) + [
                'panel_session_id' => null,
                'name'             => '',
                'email'            => $email,
                'interest_type'    => 'curious',
                'notes'            => self::BANK_NOTE,
                'consented_at'     => now(),
            ]);
        }

        // Sync to EmailOctopus (fails soft: never blocks the signup).
        $this->emailOctopus->subscribe(
            $validated['email'],
            [],
            ['waitlist', 'footer']
        );

        return redirect()->back()->with('waitlist_success', 'You\'re on the list! We\'ll keep you updated.');
    }
}
