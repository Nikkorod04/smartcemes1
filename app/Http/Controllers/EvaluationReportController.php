<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ActivityEvaluation;
use App\Models\ExtensionProject;
use App\Services\ActivityEvaluationSummary;
use App\Services\ReportPdfService;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV and PDF exports for the anonymous F-CES-004 responses (2026-11-27).
 *
 * Two audiences, two scopes:
 *
 * - An activity's CSV/PDF follows the same access as its evaluation screen
 *   (Admin, Secretary, project lead, assigned faculty).
 * - A project roll-up is an office report, so it stays with Admin and Secretary.
 *   The project sheet contains comments from every activity in the project,
 *   including ones a faculty member is not assigned to.
 */
class EvaluationReportController extends Controller
{
    private const HEADER = [
        'Project code',
        'Project title',
        'Activity',
        'Activity date',
        'Submitted (server)',
        'Answered at',
        'Satisfaction (1-5)',
        'Group activities',
        'Facilitation',
        'Food',
        'Venue',
        'Delivery mean',
        'Before mean',
        'After mean',
        'Topics and speakers',
        'Before and after',
        'Wants more information on',
        'Comments',
    ];

    public function activityCsv(Activity $activity): StreamedResponse
    {
        abort_unless(auth()->user()->can('viewEvaluation', $activity), 403);

        $activity->loadMissing('program');

        $rows = $activity->evaluations()
            ->orderBy('created_at')
            ->get(ActivityEvaluationSummary::columns())
            ->map(fn (ActivityEvaluation $evaluation) => $this->row(
                $evaluation,
                $activity->program,
                $activity,
            ))
            ->all();

        return $this->csv($rows, $this->filename('evaluation', $activity->program?->code, $activity->id));
    }

    public function activityPdf(Activity $activity): Response
    {
        abort_unless(auth()->user()->can('viewEvaluation', $activity), 403);

        $activity->loadMissing('program');

        $summary = ActivityEvaluationSummary::forActivity($activity);

        return app(ReportPdfService::class)->stream(
            'reports.evaluation-summary',
            [
                'project' => $activity->program,
                'activity' => $activity,
                'summary' => $summary,
                'comments' => $activity->evaluations()
                    ->whereNotNull('comments')
                    ->latest('created_at')
                    ->limit(15)
                    ->get(['activity_id', 'satisfaction', 'comments', 'created_at']),
                'scopeLabel' => $summary['total'].' anonymous '.($summary['total'] === 1 ? 'response' : 'responses'),
            ],
            'Training Evaluation Summary',
            $activity->title,
            $this->filename('evaluation', $activity->program?->code, $activity->id, 'pdf'),
            true,
            'A4',
            'beneficiary',
        );
    }

    public function projectCsv(ExtensionProject $project): StreamedResponse
    {
        $this->authorizeOffice($project);

        $rows = $this->projectEvaluations($project)
            ->map(fn (ActivityEvaluation $evaluation) => $this->row(
                $evaluation,
                $project,
                $evaluation->activity,
            ))
            ->all();

        return $this->csv($rows, $this->filename('evaluation', $project->code, null, 'csv', true));
    }

    public function projectPdf(ExtensionProject $project): Response
    {
        $this->authorizeOffice($project);

        $summary = ActivityEvaluationSummary::forProject($project);

        return app(ReportPdfService::class)->stream(
            'reports.evaluation-summary',
            [
                'project' => $project,
                'activity' => null,
                'summary' => $summary,
                'comments' => ActivityEvaluation::query()
                    ->with('activity:id,title')
                    ->whereIn('activity_id', $project->activities()->pluck('id'))
                    ->whereNotNull('comments')
                    ->latest('created_at')
                    ->limit(20)
                    ->get(['id', 'activity_id', 'satisfaction', 'comments', 'created_at']),
                'scopeLabel' => $summary['total'].' anonymous '.($summary['total'] === 1 ? 'response' : 'responses'),
            ],
            'Project Evaluation Summary',
            $project->code.' · '.$project->title,
            $this->filename('evaluation', $project->code, null, 'pdf', true),
            true,
            'A4',
            'beneficiary',
        );
    }

    /**
     * @return Collection<int, ActivityEvaluation>
     */
    private function projectEvaluations(ExtensionProject $project): Collection
    {
        return ActivityEvaluation::query()
            ->with('activity:id,title,planned_start_date')
            ->whereIn('activity_id', $project->activities()->pluck('id'))
            ->orderBy('created_at')
            ->get(ActivityEvaluationSummary::columns());
    }

    /**
     * @param  list<array<int, string|int|float|null>>  $rows
     */
    private function csv(array $rows, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');

            // Excel reads a BOM as "this is UTF-8"; without it, en dashes and
            // curly quotes arrive as mojibake on a Windows desktop.
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::HEADER);

            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array<int, string|int|float|null>
     */
    private function row(ActivityEvaluation $evaluation, ?ExtensionProject $project, ?Activity $activity): array
    {
        $responses = is_array($evaluation->responses) ? $evaluation->responses : [];
        $delivery = collect($responses['delivery'] ?? [])
            ->filter(fn ($row) => filled($row['topic'] ?? null) || filled($row['speaker'] ?? null) || filled($row['rating'] ?? null))
            ->values();
        $beforeAfter = collect($responses['before_after'] ?? [])
            ->filter(fn ($row) => filled($row['topic'] ?? null) || filled($row['before'] ?? null) || filled($row['after'] ?? null))
            ->values();

        $deliveryMean = $delivery->pluck('rating')->filter(fn ($value) => is_numeric($value))->avg();
        $beforeMean = $beforeAfter->pluck('before')->filter(fn ($value) => is_numeric($value))->avg();
        $afterMean = $beforeAfter->pluck('after')->filter(fn ($value) => is_numeric($value))->avg();

        return [
            $project?->code ?? '',
            $project?->title ?? '',
            $activity?->title ?? 'Activity not found',
            $activity?->planned_start_date?->format('Y-m-d') ?? '',
            $evaluation->created_at?->format('Y-m-d H:i:s') ?? '',
            $evaluation->captured_at?->format('Y-m-d H:i:s') ?? '',
            $evaluation->satisfaction,
            $responses['group_activities'] ?? null,
            $responses['facilitation'] ?? null,
            $responses['food'] ?? null,
            $responses['venue'] ?? null,
            $deliveryMean === null ? null : round($deliveryMean, 2),
            $beforeMean === null ? null : round($beforeMean, 2),
            $afterMean === null ? null : round($afterMean, 2),
            $delivery
                ->map(fn ($row) => trim(($row['topic'] ?? '').(filled($row['speaker'] ?? null) ? ' — '.$row['speaker'] : ''))
                    .(filled($row['rating'] ?? null) ? ': '.$row['rating'].'/5' : ''))
                ->filter()
                ->implode('; '),
            $beforeAfter
                ->map(fn ($row) => trim((string) ($row['topic'] ?? ''))
                    .(filled($row['topic'] ?? null) ? ': ' : '')
                    .($row['before'] ?? '—').' → '.($row['after'] ?? '—'))
                ->implode('; '),
            $responses['more_topics'] ?? null,
            $evaluation->comments,
        ];
    }

    private function authorizeOffice(ExtensionProject $project): void
    {
        $user = auth()->user();

        abort_unless(
            $user !== null && ($user->isAdmin() || $user->isSecretary()),
            403,
        );

        abort_unless($user->can('view', $project), 403);
    }

    private function filename(string $prefix, ?string $code, ?int $id = null, string $extension = 'csv', bool $project = false): string
    {
        $parts = array_filter([$prefix, $code, $project ? 'project' : $id, now()->format('Ymd')]);

        $filename = preg_replace('/[^A-Za-z0-9._-]+/', '-', implode('-', $parts)) ?: $prefix;

        return $filename.'.'.$extension;
    }
}
