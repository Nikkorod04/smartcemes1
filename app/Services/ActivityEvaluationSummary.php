<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\ActivityEvaluation;
use App\Models\ExtensionProject;
use Illuminate\Support\Collection;

/**
 * Aggregates the anonymous F-CES-004 responses (2026-11-27).
 *
 * The stored row keeps the headline `satisfaction` score plus the full section
 * answers in `responses`. The page, the CSV export and the PDF summary all read
 * from here so the four surfaces cannot disagree about a mean.
 *
 * Means are computed over the answers that exist, not over the number of
 * responses: a legacy response with no section detail contributes to the
 * headline average but not to a dimension it never answered. Every mean is
 * therefore returned with its own `n`.
 */
class ActivityEvaluationSummary
{
    /** Section 1 dimensions, in the order the official form asks them. */
    public const DIMENSIONS = [
        'delivery' => 'Delivery of topic contents',
        'group_activities' => 'Participant/group activities',
        'facilitation' => 'Facilitation by trainers',
        'food' => 'Food',
        'venue' => 'Venue',
    ];

    /**
     * @return array<string, mixed>
     */
    public static function forActivity(Activity $activity): array
    {
        return self::fromEvaluations(self::evaluationsFor($activity));
    }

    /**
     * Project roll-up plus one row per activity.
     *
     * @return array<string, mixed>
     */
    public static function forProject(ExtensionProject $project): array
    {
        $activities = $project->activities()
            ->orderBy('planned_start_date')
            ->get();

        $evaluations = ActivityEvaluation::query()
            ->whereIn('activity_id', $activities->pluck('id'))
            ->get(self::columns());

        $grouped = $evaluations->groupBy('activity_id');

        $summary = self::fromEvaluations($evaluations);
        $summary['activity_rows'] = $activities
            ->map(fn (Activity $activity) => array_merge(
                ['activity' => $activity],
                self::fromEvaluations($grouped->get($activity->id, collect())),
            ))
            ->values()
            ->all();

        return $summary;
    }

    /**
     * @param  Collection<int, ActivityEvaluation>  $evaluations
     * @return array<string, mixed>
     */
    public static function fromEvaluations(Collection $evaluations): array
    {
        $dimensions = [];
        foreach (self::DIMENSIONS as $key => $label) {
            $dimensions[$key] = ['key' => $key, 'label' => $label, 'sum' => 0.0, 'n' => 0];
        }

        $beforeSum = 0.0;
        $beforeN = 0;
        $afterSum = 0.0;
        $afterN = 0;
        $topicRequests = [];
        $commentCount = 0;

        // Newest first so "latest requests" is stable regardless of the order
        // the caller loaded the rows in.
        foreach ($evaluations->sortByDesc(fn (ActivityEvaluation $row) => $row->created_at?->getTimestamp() ?? 0) as $evaluation) {
            $responses = is_array($evaluation->responses) ? $evaluation->responses : [];

            $delivery = $responses['delivery'] ?? [];
            if (is_array($delivery)) {
                foreach ($delivery as $row) {
                    self::add($dimensions['delivery'], $row['rating'] ?? null);
                }
            }

            foreach (['group_activities', 'facilitation', 'food', 'venue'] as $key) {
                self::add($dimensions[$key], $responses[$key] ?? null);
            }

            $beforeAfter = $responses['before_after'] ?? [];
            if (is_array($beforeAfter)) {
                foreach ($beforeAfter as $row) {
                    $before = self::score($row['before'] ?? null);
                    $after = self::score($row['after'] ?? null);

                    if ($before !== null) {
                        $beforeSum += $before;
                        $beforeN++;
                    }

                    if ($after !== null) {
                        $afterSum += $after;
                        $afterN++;
                    }
                }
            }

            $request = trim((string) ($responses['more_topics'] ?? ''));
            if ($request !== '') {
                $topicRequests[] = $request;
            }

            if (filled($evaluation->comments)) {
                $commentCount++;
            }
        }

        $distribution = collect(range(1, 5))
            ->mapWithKeys(fn (int $score) => [$score => 0])
            ->all();

        foreach ($evaluations as $evaluation) {
            $score = (int) $evaluation->satisfaction;
            if ($score >= 1 && $score <= 5) {
                $distribution[$score]++;
            }
        }

        $average = $evaluations->avg('satisfaction');

        return [
            'total' => $evaluations->count(),
            'average' => $average === null ? null : round((float) $average, 2),
            'distribution' => $distribution,
            'dimensions' => array_values(array_map(fn (array $dimension) => [
                'key' => $dimension['key'],
                'label' => $dimension['label'],
                'mean' => $dimension['n'] > 0 ? round($dimension['sum'] / $dimension['n'], 2) : null,
                'n' => $dimension['n'],
            ], $dimensions)),
            'before_after' => [
                'before' => $beforeN > 0 ? round($beforeSum / $beforeN, 2) : null,
                'after' => $afterN > 0 ? round($afterSum / $afterN, 2) : null,
                'gain' => $beforeN > 0 && $afterN > 0
                    ? round(($afterSum / $afterN) - ($beforeSum / $beforeN), 2)
                    : null,
                'n' => min($beforeN, $afterN),
            ],
            // Newest first, repeats removed so one long answer is not printed
            // three times because three people asked for it.
            'topic_requests' => array_values(array_unique($topicRequests)),
            'comment_count' => $commentCount,
        ];
    }

    /**
     * @return Collection<int, ActivityEvaluation>
     */
    private static function evaluationsFor(Activity $activity): Collection
    {
        return $activity->evaluations()
            ->latest('created_at')
            ->get(self::columns());
    }

    /**
     * @return list<string>
     */
    public static function columns(): array
    {
        return ['id', 'activity_id', 'satisfaction', 'comments', 'responses', 'captured_at', 'created_at'];
    }

    /**
     * @param  array{sum: float, n: int}  $dimension
     */
    private static function add(array &$dimension, mixed $value): void
    {
        $score = self::score($value);

        if ($score === null) {
            return;
        }

        $dimension['sum'] += $score;
        $dimension['n']++;
    }

    private static function score(mixed $value): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        $score = (float) $value;

        return $score >= 1 && $score <= 5 ? $score : null;
    }
}
