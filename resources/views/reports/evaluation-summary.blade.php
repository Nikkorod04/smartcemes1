@extends('layouts.pdf', ['reportTitle' => 'Evaluation Summary'])

@php
    $isProject = $activity === null;
    $beforeAfter = $summary['before_after'];
@endphp

@section('content')
    {{-- Letterhead (the beneficiary signature mode draws no header of its own). --}}
    <table style="width:100%; border:0; margin-bottom:8px;">
        <tr>
            <td style="width:52px; border:0; padding:0;">
                <img src="{{ public_path('ceso_logobig.png') }}" alt="Leyte Normal University seal" style="width:44px; height:44px;">
            </td>
            <td style="border:0; padding:0 0 0 8px; vertical-align:middle;">
                <div style="font-size:11pt; font-weight:bold; text-transform:uppercase; color:#0a2a66;">Leyte Normal University</div>
                <div style="font-size:7.5pt; font-weight:bold; text-transform:uppercase; letter-spacing:.4px; color:#475569;">Community Extension Services Office</div>
                <div style="font-size:7pt; color:#64748b;">Tacloban City, Leyte &middot; Republic of the Philippines</div>
            </td>
            <td style="border:0; padding:0; text-align:right; vertical-align:middle;">
                <div style="font-size:7pt; font-weight:bold; text-transform:uppercase; letter-spacing:.4px; color:#64748b;">SmartCEMES</div>
                <div style="font-size:7pt; color:#64748b;">Generated {{ now()->format('M j, Y g:i A') }}</div>
            </td>
        </tr>
    </table>

    <div style="border-bottom:2px solid #0a2a66; margin-bottom:8px;"></div>

    <div style="margin-bottom:6px;">
        <div style="font-size:14pt; font-weight:bold; color:#111;">
            {{ $isProject ? 'Project Evaluation Summary' : 'Training Evaluation Summary' }}
        </div>
        <div style="font-size:9pt; font-weight:bold; color:#0a2a66;">
            {{ $project?->code }} &middot; {{ $project?->title ?? 'Project not set' }}
        </div>
        @if (! $isProject)
            <div style="font-size:8pt; font-weight:bold; color:#334155; margin-top:2px;">{{ $activity->title }}</div>
            <div style="font-size:7.5pt; color:#475569; margin-top:1px;">
                {{ $activity->planned_start_date?->format('F j, Y') ?? '—' }}
                &middot; {{ $activity->venue ?: 'Venue not set' }}
            </div>
        @endif
        <div style="font-size:7.5pt; color:#475569; margin-top:1px;">
            {{ $scopeLabel }} &middot; Anonymous F-CES-004 Training Evaluation Form
        </div>
    </div>

    {{-- Headline tiles ------------------------------------------------------- --}}
    <table style="width:100%; border:0; margin-bottom:8px;">
        <tr>
            <td style="width:25%; border:1px solid #dbe1ea; padding:5px; vertical-align:top;">
                <div style="font-size:6pt; text-transform:uppercase; color:#64748b;">Responses</div>
                <div style="font-size:14pt; font-weight:bold; color:#111;">{{ $summary['total'] }}</div>
                <div style="font-size:6pt; color:#64748b;">{{ $summary['comment_count'] }} with a comment</div>
            </td>
            <td style="width:25%; border:1px solid #dbe1ea; padding:5px; vertical-align:top;">
                <div style="font-size:6pt; text-transform:uppercase; color:#64748b;">Average score</div>
                <div style="font-size:14pt; font-weight:bold; color:#0a2a66;">{{ $summary['average'] ?? '—' }} <span style="font-size:7pt; color:#64748b;">/ 5</span></div>
                <div style="font-size:6pt; color:#64748b;">Headline quality score</div>
            </td>
            <td style="width:25%; border:1px solid #dbe1ea; padding:5px; vertical-align:top;">
                <div style="font-size:6pt; text-transform:uppercase; color:#64748b;">Before &rarr; After</div>
                <div style="font-size:14pt; font-weight:bold; color:#111;">
                    {{ $beforeAfter['before'] ?? '—' }} &rarr; {{ $beforeAfter['after'] ?? '—' }}
                </div>
                <div style="font-size:6pt; color:#64748b;">
                    @if ($beforeAfter['gain'] !== null)
                        {{ $beforeAfter['gain'] >= 0 ? '+' : '' }}{{ $beforeAfter['gain'] }} self-assessed gain &middot; n = {{ $beforeAfter['n'] }}
                    @else
                        No before/after answers yet
                    @endif
                </div>
            </td>
            <td style="width:25%; border:1px solid #dbe1ea; padding:5px; vertical-align:top;">
                <div style="font-size:6pt; text-transform:uppercase; color:#64748b;">Topics requested</div>
                <div style="font-size:14pt; font-weight:bold; color:#111;">{{ count($summary['topic_requests']) }}</div>
                <div style="font-size:6pt; color:#64748b;">Distinct answers</div>
            </td>
        </tr>
    </table>

    {{-- Quality by area ------------------------------------------------------ --}}
    <div class="report-section">
        <h2>Quality by area</h2>
        <table>
            <thead>
                <tr>
                    <th style="width:56%;">Area</th>
                    <th style="width:22%; text-align:right;">Mean</th>
                    <th style="width:22%; text-align:right;">Answers</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($summary['dimensions'] as $dimension)
                    <tr>
                        <td>{{ $dimension['label'] }}</td>
                        <td style="text-align:right; font-weight:bold;">{{ $dimension['mean'] ?? '—' }}</td>
                        <td style="text-align:right;">{{ $dimension['n'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p style="font-size:6.5pt; color:#666; margin-top:2px;">
            Each mean counts only the answers that addressed that area.
        </p>
    </div>

    {{-- Score distribution --------------------------------------------------- --}}
    <div class="report-section">
        <h2>Score distribution</h2>
        <table>
            <thead>
                <tr>
                    <th style="width:20%;">Score</th>
                    <th style="width:20%; text-align:right;">Answers</th>
                    <th style="width:60%;">Share</th>
                </tr>
            </thead>
            <tbody>
                @foreach (array_reverse($summary['distribution'], true) as $score => $count)
                    @php
                        $pct = $summary['total'] > 0 ? round($count / $summary['total'] * 100) : 0;
                    @endphp
                    <tr>
                        <td>{{ $score }} / 5</td>
                        <td style="text-align:right;">{{ $count }}</td>
                        <td>{{ $pct }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($isProject)
        {{-- Activity breakdown ------------------------------------------------ --}}
        <div class="report-section">
            <h2>By activity</h2>
            <table>
                <thead>
                    <tr>
                        <th style="width:44%;">Activity</th>
                        <th style="width:14%;">Date</th>
                        <th style="width:12%; text-align:right;">Responses</th>
                        <th style="width:12%; text-align:right;">Average</th>
                        <th style="width:18%; text-align:right;">Before &rarr; After</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($summary['activity_rows'] as $row)
                        <tr>
                            <td>{{ $row['activity']->title }}</td>
                            <td>{{ $row['activity']->planned_start_date?->format('M j, Y') ?? '—' }}</td>
                            <td style="text-align:right;">{{ $row['total'] }}</td>
                            <td style="text-align:right; font-weight:bold;">{{ $row['average'] ?? '—' }}</td>
                            <td style="text-align:right;">
                                {{ $row['before_after']['before'] ?? '—' }} &rarr; {{ $row['before_after']['after'] ?? '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">No activities in this project.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    {{-- Requested topics ----------------------------------------------------- --}}
    <div class="report-section">
        <h2>Topics participants want more of</h2>
        @if (count($summary['topic_requests']) > 0)
            <ul style="margin:0; padding-left:12px;">
                @foreach (array_slice($summary['topic_requests'], 0, 10) as $request)
                    <li style="font-size:7.2pt; margin-bottom:1px;">{{ $request }}</li>
                @endforeach
            </ul>
        @else
            <p style="color:#777;">No topic requests yet.</p>
        @endif
    </div>

    {{-- Comments ------------------------------------------------------------- --}}
    <div class="report-section">
        <h2>Written comments</h2>
        @forelse ($comments as $comment)
            <div style="border-bottom:1px solid #e5e7eb; padding:3px 0;">
                <div style="font-size:6.5pt; color:#64748b;">
                    <span style="font-weight:bold; color:#0a2a66;">{{ $comment->satisfaction }}/5</span>
                    &middot; {{ $comment->created_at?->format('M j, Y g:i A') }}
                    @if ($isProject && $comment->activity)
                        &middot; {{ $comment->activity->title }}
                    @endif
                </div>
                <div style="font-size:7.2pt; color:#222;">{!! nl2br(e($comment->comments)) !!}</div>
            </div>
        @empty
            <p style="color:#777;">No written comments yet.</p>
        @endforelse
    </div>

    <p style="margin-top:8px; font-size:6.8pt; color:#666;">
        Anonymous participant feedback. The before/after figures are self-assessed and are not a pre/post test.
        Public responses are reported separately from the XLSX evaluation import and never change a beneficiary's record.
    </p>
@endsection
