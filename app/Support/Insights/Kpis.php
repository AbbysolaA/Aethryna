<?php

namespace App\Support\Insights;

use App\Models\Assessment;
use App\Models\PromptUnlock;
use App\Models\SessionRegistration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The dashboard's headline numbers: each a total, the last 30 days against
 * the 30 before, and twelve weeks of history for the sparkline.
 */
class Kpis
{
    public const WEEKS = 12;

    /** @return array<int, array{key:string,label:string,icon:string,value:int,recent:int,previous:int,delta:array,series:array,hint:string,url:?string}> */
    public static function all(): array
    {
        $registrations = SessionRegistration::get(['email', 'created_at']);

        // A contact is an address; the date they joined the bank is their
        // first registration.
        $firstSeen = $registrations
            ->groupBy(fn ($r) => strtolower($r->email))
            ->map(fn ($rows) => $rows->min('created_at'))
            ->values();

        $unlocks = PromptUnlock::pluck('created_at');
        $completed = Assessment::where('status', 'completed')->get(['created_at', 'completed_at'])
            ->map(fn ($a) => $a->completed_at ?? $a->created_at);

        return [
            self::card('contacts', 'Contacts in the bank', 'fa-address-book', $firstSeen, $firstSeen->count(),
                'Everyone who has registered or been imported, once each.', route('admin.registrations.index')),
            self::card('registrations', 'Session registrations', 'fa-ticket', $registrations->pluck('created_at'), $registrations->count(),
                'Sign-ups across every session, including repeat attenders.', route('admin.registrations.index')),
            self::card('unlocks', 'Prompt unlocks', 'fa-unlock-keyhole', $unlocks, $unlocks->count(),
                'People who gave their details to get a session\'s prompts.', route('admin.insights.funnels', ['funnel' => 'prompts'])),
            self::card('assessments', 'Assessments completed', 'fa-brain', $completed, $completed->count(),
                'Finished career assessments.', route('admin.assessments.index')),
        ];
    }

    private static function card(string $key, string $label, string $icon, Collection $dates, int $total, string $hint, ?string $url): array
    {
        $now = now();
        $recent = $dates->filter(fn ($d) => $d && Carbon::parse($d)->gt($now->copy()->subDays(30)))->count();
        $previous = $dates->filter(fn ($d) => $d
            && Carbon::parse($d)->gt($now->copy()->subDays(60))
            && Carbon::parse($d)->lte($now->copy()->subDays(30)))->count();

        return [
            'key'      => $key,
            'label'    => $label,
            'icon'     => $icon,
            'value'    => $total,
            'recent'   => $recent,
            'previous' => $previous,
            'delta'    => self::delta($recent, $previous),
            'series'   => self::weekly($dates),
            'hint'     => $hint,
            'url'      => $url,
        ];
    }

    /** "+12%" against the previous 30 days, or "new" when there was nothing before. */
    public static function delta(int $recent, int $previous): array
    {
        if ($previous === 0) {
            return $recent > 0
                ? ['text' => '+'.$recent.' new', 'tone' => 'up']
                : ['text' => 'No change', 'tone' => 'flat'];
        }

        $pct = (int) round(($recent - $previous) / $previous * 100);

        return [
            'text' => ($pct > 0 ? '+' : '').$pct.'%',
            'tone' => $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'flat'),
        ];
    }

    /** Counts per week, oldest first, for the last WEEKS weeks. */
    public static function weekly(Collection $dates): array
    {
        $start = now()->startOfWeek()->subWeeks(self::WEEKS - 1);
        $buckets = array_fill(0, self::WEEKS, 0);

        foreach ($dates as $date) {
            if (! $date) {
                continue;
            }
            $week = (int) floor($start->diffInDays(Carbon::parse($date), false) / 7);
            if ($week >= 0 && $week < self::WEEKS) {
                $buckets[$week]++;
            }
        }

        return $buckets;
    }

    /** SVG path data for a sparkline 96 x 30. */
    public static function sparkPaths(array $series): array
    {
        $max = max(1, max($series ?: [0]));
        $n = max(1, count($series) - 1);
        $points = collect($series)->map(fn ($v, $i) => [round($i / $n * 96, 1), round(28 - ($v / $max) * 26, 1)]);

        $line = 'M'.$points->map(fn ($p) => $p[0].' '.$p[1])->implode(' L');

        return ['line' => $line, 'area' => $line.' L96 30 L0 30 Z'];
    }
}
