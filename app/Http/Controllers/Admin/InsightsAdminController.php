<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Insights\Funnels;
use App\Support\Insights\Retention;
use App\Support\Insights\SpeakerTracker;
use Illuminate\Http\Request;

/** The read-only insight screens: speaker tracker, audience retention, funnels. */
class InsightsAdminController extends Controller
{
    public function speakers(Request $request)
    {
        $rows = SpeakerTracker::rows();
        $filter = in_array($request->query('show'), ['missing', 'ready'], true) ? $request->query('show') : 'all';

        $shown = match ($filter) {
            'missing' => $rows->filter(fn ($r) => $r['done'] < $r['total']),
            'ready'   => $rows->filter(fn ($r) => $r['done'] === $r['total']),
            default   => $rows,
        };

        return view('admin.insights.speakers', [
            'groups' => $shown->groupBy(fn ($r) => $r['panel']->id)->map(fn ($g) => ['panel' => $g->first()['panel'], 'rows' => $g]),
            'filter' => $filter,
            'counts' => [
                'all'     => $rows->count(),
                'missing' => $rows->filter(fn ($r) => $r['done'] < $r['total'])->count(),
                'ready'   => $rows->filter(fn ($r) => $r['done'] === $r['total'])->count(),
            ],
        ]);
    }

    public function audience()
    {
        return view('admin.insights.audience', Retention::build());
    }

    public function funnels(Request $request)
    {
        return view('admin.insights.funnels', Funnels::build(
            (string) $request->query('funnel', 'sessions'),
            $request->query('channel') ? (string) $request->query('channel') : null,
        ) + ['funnels' => Funnels::FUNNELS]);
    }
}
