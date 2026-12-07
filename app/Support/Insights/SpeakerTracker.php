<?php

namespace App\Support\Insights;

use App\Models\PanelSession;
use App\Models\PanelSpeaker;
use App\Models\SessionPrompt;
use Illuminate\Support\Collection;

/**
 * What each speaker still owes the session, and what the team still owes
 * the speaker: headshot, bio, LinkedIn for tagging, their topic, and, for
 * sessions that publish prompts, their prompts.
 *
 * Covers speakers on upcoming sessions and on sessions in the last 60 days:
 * the window where a missing photo or missing prompts still matters.
 */
class SpeakerTracker
{
    public const RECENT_DAYS = 60;

    /** @return Collection<int, array> one row per speaker per session */
    public static function rows(): Collection
    {
        $panels = PanelSession::with('speakers')
            ->where(fn ($q) => $q->whereIn('status', ['upcoming', 'live'])
                ->orWhere('event_date', '>', now()->subDays(self::RECENT_DAYS)))
            ->orderBy('event_date')
            ->get();

        $promptCounts = SessionPrompt::whereIn('panel_session_id', $panels->pluck('id'))
            ->get(['panel_session_id', 'panel_speaker_id'])
            ->groupBy('panel_session_id');

        return $panels->flatMap(function (PanelSession $panel) use ($promptCounts) {
            $prompts = $promptCounts->get($panel->id, collect());
            // A session publishes prompts once anyone's are up; only then is
            // a speaker without any "missing" theirs.
            $publishesPrompts = $prompts->isNotEmpty();

            return $panel->speakers->map(function (PanelSpeaker $speaker) use ($panel, $prompts, $publishesPrompts) {
                $mine = $prompts->where('panel_speaker_id', $speaker->id)->count();

                $checks = [
                    'headshot' => ['Headshot', $speaker->hasPhotoFile()],
                    'bio'      => ['Bio', mb_strlen(trim((string) $speaker->bio)) >= 40],
                    'linkedin' => ['LinkedIn to tag', (bool) $speaker->linkedin_url],
                    'topic'    => ['Topic', (bool) ($speaker->pivot->topic || $speaker->pivot->build_note)],
                ];

                if ($publishesPrompts) {
                    $checks['prompts'] = [$mine ? $mine.' '.($mine === 1 ? 'prompt' : 'prompts') : 'Prompts', $mine > 0];
                }

                $done = collect($checks)->filter(fn ($c) => $c[1])->count();

                return [
                    'speaker' => $speaker,
                    'panel'   => $panel,
                    'checks'  => $checks,
                    'done'    => $done,
                    'total'   => count($checks),
                    'percent' => (int) round($done / max(1, count($checks)) * 100),
                    'upcoming'=> $panel->isUpcoming() && ! $panel->hasHappened(),
                ];
            });
        })->values();
    }

    /** The gaps that matter most, as Needs attention items. */
    public static function gaps(): array
    {
        $items = [];

        foreach (self::rows() as $row) {
            $name = $row['speaker']->name;
            $where = $row['panel']->tagline;
            $url = route('admin.speakers.edit', $row['speaker']);

            if ($row['upcoming'] && ! $row['checks']['headshot'][1]) {
                $items[] = Attention::item('warn', 'No headshot for '.$name.' ('.$where.').', $url, 'Upload');
            }

            if (isset($row['checks']['prompts']) && ! $row['checks']['prompts'][1]) {
                $items[] = Attention::item('info', 'No prompts from '.$name.' for '.$where.' yet.', route('admin.panels.edit', $row['panel']).'#prompts', 'Add');
            }
        }

        return $items;
    }
}
