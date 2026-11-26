@extends('layouts.pdf', ['reportTitle' => 'Activity Attendance'])

@section('content')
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
        <div style="font-size:14pt; font-weight:bold; color:#111;">Activity Attendance Sheet</div>
        <div style="font-size:9pt; font-weight:bold; color:#0a2a66;">{{ $project?->code }} &middot; {{ $activity->title }}</div>
        <div style="font-size:7.5pt; color:#475569; margin-top:2px;">
            {{ $activity->planned_start_date?->format('F j, Y') ?? '—' }}
            &middot; {{ $activity->venue ?: 'Venue not set' }}
            &middot; {{ $project?->title ?? 'Project not set' }}
        </div>
        <div style="font-size:7.5pt; color:#475569; margin-top:1px;">{{ $scopeLabel }}</div>
    </div>

    <table class="sc-table" style="margin-top:8px;">
        <thead>
            <tr>
                <th style="width:5%;">No.</th>
                <th style="width:30%;">Beneficiary</th>
                <th style="width:26%;">Community / Partner School</th>
                <th style="width:14%;">Date</th>
                <th style="width:13%;">Status</th>
                <th style="width:12%;">Remarks</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $row->beneficiary?->fullName() ?? '—' }}</td>
                    <td>{{ $row->beneficiary?->community?->name ?? $row->beneficiary?->barangay ?? '—' }}</td>
                    <td>{{ $row->attendance_date?->format('M j, Y') ?? '—' }}</td>
                    <td>{{ ucfirst($row->status) }}</td>
                    <td>{{ $row->remarks ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6">No attendance has been recorded for this activity yet.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table style="width:100%; margin-top:10px; border:0;">
        <tr>
            <td style="border:0; font-size:8pt; color:#475569;">
                <b>Summary:</b>
                Present {{ $counts['present'] ?? 0 }} &middot;
                Late {{ $counts['late'] ?? 0 }} &middot;
                Absent {{ $counts['absent'] ?? 0 }} &middot;
                Excused {{ $counts['excused'] ?? 0 }}
            </td>
        </tr>
    </table>

    <p style="margin-top:8px; font-size:7pt; color:#666;">
        This sheet reflects the attendance records saved in SmartCEMES. Blank statuses are not included.
    </p>
@endsection
