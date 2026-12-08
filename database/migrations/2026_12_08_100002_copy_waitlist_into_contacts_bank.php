<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Everyone already on the footer waitlist, into the contacts bank.
 *
 * Until now waitlist sign-ups lived only in waitlist_entries (and
 * EmailOctopus), so the admin never showed them and no campaign reached
 * them. New sign-ups now go into the bank as they arrive; this brings in
 * the ones from before. Addresses already in the bank are left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $inBank = DB::table('session_registrations')->pluck('email')
            ->map(fn ($e) => strtolower(trim((string) $e)))->flip();

        $rows = DB::table('waitlist_entries')->orderBy('created_at')->get(['email', 'created_at'])
            ->unique(fn ($w) => strtolower(trim((string) $w->email)))
            ->reject(fn ($w) => $inBank->has(strtolower(trim((string) $w->email))))
            ->map(fn ($w) => [
                'panel_session_id' => null,
                'name'             => '',
                'email'            => strtolower(trim((string) $w->email)),
                'interest_type'    => 'curious',
                'notes'            => 'Joined the waitlist (website footer)',
                'consented_at'     => $w->created_at,
                'created_at'       => $w->created_at ?? now(),
                'updated_at'       => now(),
            ])->values()->all();

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('session_registrations')->insert($chunk);
        }
    }

    public function down(): void
    {
        DB::table('session_registrations')
            ->whereNull('panel_session_id')
            ->where('notes', 'Joined the waitlist (website footer)')
            ->delete();
    }
};
