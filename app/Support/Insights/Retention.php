<?php

namespace App\Support\Insights;

use App\Models\PanelSession;
use App\Models\PromptUnlock;
use App\Models\SessionRegistration;
use Illuminate\Support\Collection;

/**
 * Do the Sessions build a returning audience?
 *
 * People are grouped by the first session they registered for (their
 * cohort). Each later session's column is the share of that cohort who
 * registered for it too. Registration, not attendance: the site has no
 * record of who actually joined a call. Contacts imported from EmailOctopus
 * belong to no session, so they sit outside the grid and are counted
 * separately.
 */
class Retention
{
    public static function build(): array
    {
        $panels = PanelSession::whereNotNull('event_date')->orderBy('event_date')->get(['id', 'tagline', 'title', 'slug', 'event_date']);
        $order = $panels->pluck('id')->flip();

        // email => [panel ids]
        $byEmail = SessionRegistration::whereNotNull('panel_session_id')
            ->get(['email', 'panel_session_id'])
            ->filter(fn ($r) => $order->has($r->panel_session_id))
            ->groupBy(fn ($r) => strtolower($r->email))
            ->map(fn ($rows) => $rows->pluck('panel_session_id')->unique()->sortBy(fn ($id) => $order[$id])->values());

        $unlocked = PromptUnlock::pluck('email')->map(fn ($e) => strtolower($e))->flip();

        $rows = $panels->map(function ($panel) use ($panels, $byEmail, $order, $unlocked) {
            $cohort = $byEmail->filter(fn ($ids) => $ids->first() === $panel->id);
            $size = $cohort->count();

            $cells = $panels->mapWithKeys(function ($later) use ($panel, $cohort, $size, $order) {
                if ($order[$later->id] <= $order[$panel->id]) {
                    return [$later->id => null];
                }

                $back = $cohort->filter(fn ($ids) => $ids->contains($later->id))->count();

                return [$later->id => ['count' => $back, 'pct' => $size ? (int) round($back / $size * 100) : 0]];
            });

            $anyLater = $cohort->filter(fn ($ids) => $ids->count() > 1)->count();
            $didUnlock = $cohort->keys()->filter(fn ($e) => $unlocked->has($e))->count();

            return [
                'panel'    => $panel,
                'size'     => $size,
                'cells'    => $cells,
                'returned' => ['count' => $anyLater, 'pct' => $size ? (int) round($anyLater / $size * 100) : 0],
                'unlocked' => ['count' => $didUnlock, 'pct' => $size ? (int) round($didUnlock / $size * 100) : 0],
            ];
        })->filter(fn ($row) => $row['size'] > 0)->values();

        $people = $byEmail->count();
        $returners = $byEmail->filter(fn ($ids) => $ids->count() > 1)->count();

        $imported = SessionRegistration::whereNull('panel_session_id')->pluck('email')
            ->map(fn ($e) => strtolower($e))->unique()
            ->reject(fn ($e) => $byEmail->has($e))->count();

        return [
            'panels'    => $panels,
            'rows'      => $rows,
            'people'    => $people,
            'returners' => $returners,
            'rate'      => $people ? (int) round($returners / $people * 100) : 0,
            'imported'  => $imported,
            'perPerson' => $people ? round($byEmail->sum(fn ($ids) => $ids->count()) / $people, 1) : 0,
        ];
    }
}
