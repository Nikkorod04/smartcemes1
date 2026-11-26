<?php

namespace App\Http\Controllers;

use App\Models\ActivityEvaluation;
use App\Models\ActivityEvaluationLink;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The unauthenticated public evaluation form for one activity (Phase 2).
 *
 * The token in the URL is the authorization, so the POST is CSRF-exempt by
 * design (see bootstrap/app.php) and rate-limited instead. The form is a short
 * Alpine page with one POST: satisfaction 1–5 and an optional comment.
 *
 * It is deliberately anonymous. A response cannot be tied back to a beneficiary,
 * so it never feeds the activity's per-beneficiary pre/post means — those remain
 * the XLSX import's job. The office sees the public aggregate and comments only.
 */
class PublicActivityEvaluationController extends Controller
{
    public function show(string $token): View|Response
    {
        $link = ActivityEvaluationLink::with('activity.program')->where('token', $token)->first();

        if ($link === null) {
            return response()->view('activities.public-evaluation-inactive', ['reason' => 'unknown'], 404);
        }

        if (! $link->isActive()) {
            return response()->view('activities.public-evaluation-inactive', [
                'reason' => $link->isRevoked() ? 'revoked' : 'expired',
            ], 410);
        }

        return view('activities.public-evaluation', [
            'link' => $link,
            'activity' => $link->activity,
            'project' => $link->activity->program,
            'config' => [
                'token' => $link->token,
                'submitUrl' => route('activity.evaluation.submit', ['token' => $link->token]),
                // One id per page load: a retried POST cannot write twice.
                'clientUuid' => (string) Str::uuid(),
                'maxComments' => 1000,
                'labels' => self::labels(),
                'qualityLabels' => [
                    1 => 'Poor',
                    2 => 'Fair',
                    3 => 'Good',
                    4 => 'Very Good',
                    5 => 'Excellent',
                ],
                'knowledgeLabels' => [
                    1 => 'No knowledge',
                    2 => 'A little',
                    3 => 'Some',
                    4 => 'A lot',
                    5 => 'Excellent',
                ],
            ],
        ]);
    }

    public function store(Request $request, string $token): JsonResponse
    {
        $link = ActivityEvaluationLink::where('token', $token)->first();

        if ($link === null) {
            return response()->json(['message' => 'This link is not valid.'], 404);
        }

        if (! $link->isActive()) {
            return response()->json([
                'message' => $link->isRevoked()
                    ? 'This link has been closed.'
                    : 'This link has expired.',
                'reason' => $link->isRevoked() ? 'revoked' : 'expired',
            ], 410);
        }

        // A field no respondent can see and no keyboard reaches. Bots fill it;
        // answering 201 without storing anything tells them nothing.
        if ($request->filled('website')) {
            return response()->json(['status' => 'created'], 201);
        }

        $detailed = $request->has('group_activities') || $request->has('delivery');

        $rules = [
            'satisfaction' => [$detailed ? 'nullable' : 'required', 'integer', 'between:1,5'],
            'comments' => ['nullable', 'string', 'max:1000'],
            'client_uuid' => ['nullable', 'uuid'],
            'captured_at' => ['nullable', 'date'],
        ];

        if ($detailed) {
            $rules += [
                'group_activities' => ['required', 'integer', 'between:1,5'],
                'facilitation' => ['required', 'integer', 'between:1,5'],
                'food' => ['required', 'integer', 'between:1,5'],
                'venue' => ['required', 'integer', 'between:1,5'],
                'delivery' => ['nullable', 'array', 'max:4'],
                'delivery.*.topic' => ['nullable', 'string', 'max:255'],
                'delivery.*.speaker' => ['nullable', 'string', 'max:255'],
                'delivery.*.rating' => ['nullable', 'integer', 'between:1,5'],
                'before_after' => ['nullable', 'array', 'max:4'],
                'before_after.*.topic' => ['nullable', 'string', 'max:255'],
                'before_after.*.before' => ['nullable', 'integer', 'between:1,5'],
                'before_after.*.after' => ['nullable', 'integer', 'between:1,5'],
                'more_topics' => ['nullable', 'string', 'max:1000'],
            ];
        }

        $data = $request->validate($rules);

        $responses = null;
        $satisfaction = $data['satisfaction'] ?? null;

        if ($detailed) {
            $delivery = collect($data['delivery'] ?? [])
                ->filter(fn ($row) => filled($row['topic'] ?? null) || filled($row['speaker'] ?? null) || filled($row['rating'] ?? null))
                ->values();

            if ($delivery->contains(fn ($row) => (filled($row['topic'] ?? null) || filled($row['speaker'] ?? null)) && empty($row['rating']))) {
                throw ValidationException::withMessages([
                    'delivery' => 'Rate each topic/speaker row you fill in.',
                ]);
            }

            $beforeAfter = collect($data['before_after'] ?? [])
                ->filter(fn ($row) => filled($row['topic'] ?? null) || filled($row['before'] ?? null) || filled($row['after'] ?? null))
                ->values();

            if ($beforeAfter->contains(fn ($row) => filled($row['topic'] ?? null) && (empty($row['before']) || empty($row['after'])))) {
                throw ValidationException::withMessages([
                    'before_after' => 'Add both before and after scores for each topic.',
                ]);
            }

            $quality = collect([
                $data['group_activities'],
                $data['facilitation'],
                $data['food'],
                $data['venue'],
            ])->merge($delivery->pluck('rating'))->filter(fn ($value) => $value !== null);

            $satisfaction = max(1, min(5, (int) round((float) $quality->avg())));

            $responses = [
                'delivery' => $delivery->map(fn ($row) => [
                    'topic' => $row['topic'] ?? null,
                    'speaker' => $row['speaker'] ?? null,
                    'rating' => isset($row['rating']) ? (int) $row['rating'] : null,
                ])->all(),
                'group_activities' => (int) $data['group_activities'],
                'facilitation' => (int) $data['facilitation'],
                'food' => (int) $data['food'],
                'venue' => (int) $data['venue'],
                'before_after' => $beforeAfter->map(fn ($row) => [
                    'topic' => $row['topic'] ?? null,
                    'before' => isset($row['before']) ? (int) $row['before'] : null,
                    'after' => isset($row['after']) ? (int) $row['after'] : null,
                ])->all(),
                'more_topics' => $data['more_topics'] ?? null,
            ];
        }
        $clientUuid = $data['client_uuid'] ?? null;

        // Tap "send" twice on a flaky signal, or retry after a timeout the
        // browser never showed: same draft, same row.
        if ($clientUuid !== null) {
            $existing = ActivityEvaluation::where('client_uuid', $clientUuid)->first();

            if ($existing !== null) {
                return response()->json([
                    'status' => 'already-recorded',
                    'id' => $existing->id,
                ]);
            }
        }

        $evaluation = ActivityEvaluation::create([
            'activity_id' => $link->activity_id,
            'activity_evaluation_link_id' => $link->id,
            'client_uuid' => $clientUuid,
            'satisfaction' => (int) $satisfaction,
            'comments' => isset($data['comments']) && trim($data['comments']) !== ''
                ? trim($data['comments'])
                : null,
            'responses' => $responses,
            'captured_at' => $this->capturedAt($data['captured_at'] ?? null, $link),
        ]);

        activity()->event('activity_evaluation_public_submit')
            ->performedOn($link->activity)
            ->log('Anonymous activity evaluation submitted through a public link');

        return response()->json([
            'status' => 'created',
            'id' => $evaluation->id,
            'submitted_at' => $evaluation->created_at->toIso8601String(),
        ], 201);
    }

    /**
     * Trust the browser's clock only loosely. A wrong device date must not put
     * a response in 2038 or before the link existed.
     */
    private function capturedAt(?string $value, ActivityEvaluationLink $link): Carbon
    {
        if ($value === null || trim($value) === '') {
            return now();
        }

        try {
            $captured = Carbon::parse($value);
        } catch (\Throwable) {
            return now();
        }

        if ($captured->isFuture() || $captured->lt($link->created_at->copy()->subDay())) {
            return now();
        }

        return $captured->setTimezone(config('app.timezone'));
    }

    /** @return array<int, string> */
    private static function labels(): array
    {
        return [
            1 => 'Very dissatisfied',
            2 => 'Dissatisfied',
            3 => 'Neutral',
            4 => 'Satisfied',
            5 => 'Very satisfied',
        ];
    }
}
