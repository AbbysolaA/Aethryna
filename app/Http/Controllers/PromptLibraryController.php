<?php

namespace App\Http\Controllers;

use App\Models\PanelSession;
use Illuminate\Http\Request;

/**
 * /prompts: every prompt from every live build, in one library.
 *
 * Titles, speakers and notes are public, as they are on each session page;
 * a prompt's text shows only once its session is unlocked, through the same
 * form, the same cookie and the same record as the session page, so the
 * library is another door into the same room rather than a way round it.
 */
class PromptLibraryController extends Controller
{
    public function index(Request $request)
    {
        $sessions = PanelSession::whereHas('prompts')
            ->with(['prompts.speaker'])
            ->orderByDesc('event_date')
            ->get();

        $unlocked = SessionPromptController::unlockedIds($request);
        if ($just = session('prompts_unlocked_id')) {
            $unlocked[] = (int) $just;
        }

        $speakers = $sessions->flatMap(fn ($s) => $s->prompts->pluck('speaker'))->filter()->unique('id')->sortBy('name')->values();

        return view('prompts.library', [
            'sessions' => $sessions,
            'unlocked' => array_values(array_unique($unlocked)),
            'speakers' => $speakers,
            'total'    => $sessions->sum(fn ($s) => $s->prompts->count()),
        ]);
    }
}
