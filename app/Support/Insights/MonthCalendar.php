<?php

namespace App\Support\Insights;

use App\Models\CampaignRun;
use App\Models\PanelSession;
use App\Models\PromptUnlock;
use App\Models\SessionRegistration;
use Illuminate\Support\Carbon;

/**
 * The dashboard's month at a glance: sessions on the days they run,
 * campaign sends on the days they started, and how many people registered
 * or unlocked prompts each day.
 */
class MonthCalendar
{
    public static function build(?string $month = null): array
    {
        try {
            $first = $month && preg_match('/^\d{4}-\d{2}$/', $month)
                ? Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay()
                : now()->startOfMonth();
        } catch (\Throwable) {
            $first = now()->startOfMonth();
        }

        $last = $first->copy()->endOfMonth();
        $gridStart = $first->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $last->copy()->endOfWeek(Carbon::SUNDAY);

        $byDay = fn ($rows, string $column = 'created_at') => collect($rows)->groupBy(
            fn ($row) => Carbon::parse($row->{$column})->toDateString()
        );

        $sessions = $byDay(PanelSession::whereBetween('event_date', [$gridStart, $gridEnd->copy()->endOfDay()])->get(), 'event_date');
        $sends = $byDay(CampaignRun::whereBetween('created_at', [$gridStart, $gridEnd->copy()->endOfDay()])->get());
        $registrations = $byDay(SessionRegistration::whereBetween('created_at', [$gridStart, $gridEnd->copy()->endOfDay()])->get(['created_at']))->map->count();
        $unlocks = $byDay(PromptUnlock::whereBetween('created_at', [$gridStart, $gridEnd->copy()->endOfDay()])->get(['created_at']))->map->count();

        $busiest = max(1, (int) $registrations->max());
        $today = now()->toDateString();

        $weeks = [];
        for ($day = $gridStart->copy(); $day->lte($gridEnd); $day->addDay()) {
            $key = $day->toDateString();
            $weeks[intdiv($gridStart->diffInDays($day), 7)][] = [
                'date'          => $day->copy(),
                'inMonth'       => $day->month === $first->month,
                'isToday'       => $key === $today,
                'sessions'      => $sessions->get($key, collect()),
                'sends'         => $sends->get($key, collect()),
                'registrations' => (int) $registrations->get($key, 0),
                'unlocks'       => (int) $unlocks->get($key, 0),
                'heat'          => round(((int) $registrations->get($key, 0)) / $busiest, 2),
            ];
        }

        $inMonth = fn ($series) => $series->filter(fn ($v, $k) => str_starts_with($k, $first->format('Y-m')))->sum();

        return [
            'month'   => $first,
            'prev'    => $first->copy()->subMonth()->format('Y-m'),
            'next'    => $first->copy()->addMonth()->format('Y-m'),
            'weeks'   => $weeks,
            'totals'  => [
                'sessions'      => $sessions->filter(fn ($v, $k) => str_starts_with($k, $first->format('Y-m')))->flatten()->count(),
                'registrations' => $inMonth($registrations),
                'unlocks'       => $inMonth($unlocks),
                'sends'         => $sends->filter(fn ($v, $k) => str_starts_with($k, $first->format('Y-m')))->flatten()->sum('sent'),
            ],
        ];
    }
}
