<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Services\ReportPdfService;
use Illuminate\Http\Response;

/**
 * Per-activity attendance sheet as an A4 portrait PDF (2026-11-27).
 *
 * Admin and Secretary only, matching the attendance roster. The sheet carries
 * the recorded rows for the activity (status and remarks) and blank signature
 * lines; it does not modify attendance.
 */
class ActivityAttendancePdfController extends Controller
{
    public function __invoke(Activity $activity): Response
    {
        $activity->loadMissing('program');

        $rows = $activity->attendances()
            ->with(['beneficiary.community'])
            ->get()
            ->sortBy([
                fn ($a, $b) => strcmp((string) $a->beneficiary?->last_name, (string) $b->beneficiary?->last_name),
                fn ($a, $b) => strcmp((string) $a->beneficiary?->first_name, (string) $b->beneficiary?->first_name),
            ])
            ->values();

        $counts = $rows->groupBy('status')->map->count();

        return app(ReportPdfService::class)->stream(
            'reports.attendance-pdf',
            [
                'activity' => $activity,
                'project' => $activity->program,
                'rows' => $rows,
                'counts' => $counts,
                'scopeLabel' => $rows->count().' attendance '.($rows->count() === 1 ? 'record' : 'records'),
            ],
            'Activity Attendance',
            $activity->title,
            'attendance-'.($activity->program?->code ?? 'project').'-'.$activity->id.'.pdf',
            true,
            'A4',
            'beneficiary',
        );
    }
}
