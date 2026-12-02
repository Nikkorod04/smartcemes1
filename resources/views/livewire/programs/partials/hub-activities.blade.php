<div class="mt-4">
    <div class="sc-card p-0 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
            <div>
                <h3 class="font-bold text-[14px]">Project Activities</h3>
                <p class="text-[11.5px] text-gray-400 font-medium mt-0.5">Planned dates must fall within <span class="font-semibold">{{ $program->planned_start_date->format('M j, Y') }} – {{ $program->planned_end_date->format('M j, Y') }}</span></p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                {{-- D-G1: the same dataset as a read-only timeline. --}}
                <div class="flex overflow-hidden rounded-lg border border-gray-200 bg-gray-50/60 p-0.5">
                    <button type="button" wire:click="setActivitiesView('grid')" @class(['px-2.5 py-1 text-[11px] font-bold rounded-md transition', $activitiesView === 'grid' ? 'bg-white text-charcoal shadow-sm' : 'text-gray-400 hover:text-gray-600'])>Grid</button>
                    <button type="button" wire:click="setActivitiesView('gantt')" @class(['px-2.5 py-1 text-[11px] font-bold rounded-md transition', $activitiesView === 'gantt' ? 'bg-white text-charcoal shadow-sm' : 'text-gray-400 hover:text-gray-600'])>Gantt</button>
                </div>
            @if ($canManage)
                <button wire:click="openActivityForm(null)" class="btn btn-primary"><x-sc.icon name="calendar" class="w-4 h-4" /> Add Activity</button>
            @endif
            </div>
        </div>
        @if ($activitiesView === 'gantt')
            @include('livewire.programs.partials.hub-activities-gantt')
        @else
        <div class="overflow-x-auto">
            <table class="sc-table">
                <thead><tr><th>Activity</th><th>Date</th><th>Time</th><th>Venue</th><th class="!text-right">Trainors</th><th class="!text-right">Trainees</th><th class="!text-right">Days</th><th class="!text-right">Training Hrs</th><th>Status</th><th class="!text-right">Actions</th></tr></thead>
                <tbody>
                    @forelse ($activities as $a)
                        @php
                            $assigned = $a->faculty->map(fn ($f) => $f->user->name)->all();
                            $hasConflict = false;
                            // R4: every figure below comes from TrainingHoursService,
                            // computed once per render in Hub::render().
                            $aTrainors = $trainorsByActivity[$a->id] ?? 0;
                            $aTrainees = $traineesByActivity[$a->id] ?? 0;
                            $aSource = $traineeSourceByActivity[$a->id] ?? 'none';
                            $aHours = $trainingHoursByActivity[$a->id] ?? 0;
                        @endphp
                        <tr wire:key="act-{{ $a->id }}">
                            <td>
                                <p class="font-semibold text-charcoal">{{ $a->title }}</p>
                                <p class="text-[11px] text-gray-400">{{ $assigned ? implode(', ', $assigned) : 'No faculty assigned' }}</p>
                                <p class="mt-1 flex flex-wrap items-center gap-1">
                                    {{-- R-Q1: the trainee figure always shows WHERE it came from. --}}
                                    <span class="badge {{ $aSource === 'attendance' ? 'badge-blue' : ($aSource === 'manual' ? 'badge-gold' : 'badge-gray') }} !text-[10px]">
                                        trainee source · {{ $traineeSourceLabels[$aSource] ?? $aSource }}
                                    </span>
                                    @if (($attendancesByActivity[$a->id] ?? 0) > 0)
                                        <span class="badge badge-gray !text-[10px]">{{ $attendancesByActivity[$a->id] }} attendance</span>
                                    @else
                                        <span class="badge badge-gray !text-[10px]">No attendance yet</span>
                                    @endif
                                    @if ($a->pre_assessment_score !== null || $a->post_assessment_score !== null)
                                        <span class="badge badge-blue !text-[10px]">Pre {{ $a->pre_assessment_score === null ? '—' : number_format((float) $a->pre_assessment_score, 1) }} → Post {{ $a->post_assessment_score === null ? '—' : number_format((float) $a->post_assessment_score, 1) }}</span>
                                    @endif
                                    @if ($a->satisfaction_rating !== null)
                                        <span class="badge badge-gold !text-[10px]">{{ number_format((float) $a->satisfaction_rating, 1) }}/5 satisfaction</span>
                                    @endif
                                </p>
                            </td>
                            <td>{{ $a->planned_start_date->format('M j, Y') }}{{ $a->planned_end_date->format('M j, Y') !== $a->planned_start_date->format('M j, Y') ? ' – '.$a->planned_end_date->format('M j, Y') : '' }}</td>
                            <td class="whitespace-nowrap">{{ $a->start_time->format('g:i A') }} – {{ $a->end_time->format('g:i A') }}</td>
                            <td class="text-gray-500">{{ $a->venue ?? '—' }}</td>
                            <td class="!text-right font-semibold">{{ $aTrainors }}</td>
                            <td class="!text-right font-semibold">{{ $aTrainees > 0 ? $aTrainees : '—' }}</td>
                            <td class="!text-right text-gray-500">{{ (new \App\Services\TrainingHoursService)->formatDays($a->no_of_days ?? 1.0) }}</td>
                            <td class="!text-right font-bold text-lnu-700">{{ number_format($aHours) }}</td>
                            <td><span class="badge badge-{{ config('smartcemes.status_colors')[$a->status] ?? 'gray' }}">{{ ucfirst($a->status) }}</span></td>
                            <td class="!text-right row-actions whitespace-nowrap">
                                @can('manageAttendance', $a)
                                    <a href="{{ route('activities.attendance', $a) }}" class="btn btn-ghost !px-2 !py-1 !text-[11px]">Take attendance</a>
                                @endcan
                                @can('viewEvaluation', $a)
                                    <a href="{{ route('activities.evaluation', $a) }}" class="btn btn-ghost !px-2 !py-1 !text-[11px]">Evaluation QR</a>
                                @endcan
                                <button wire:click="openRecords({{ $a->id }})" class="btn btn-ghost !px-2 !py-1 !text-[11px]">Records</button>
                                @if ($canManage)
                                    <button wire:click="openActivityForm({{ $a->id }})" class="btn btn-outline !px-2 !py-1 !text-[11px]">Edit</button>
                                    @if (in_array($a->status, ['draft', 'ongoing']) && ! $a->planned_start_date->isFuture())
                                        <button wire:click="completeActivity({{ $a->id }})" wire:confirm="Mark activity as completed? This writes an activity log entry." class="btn btn-success-soft !px-2 !py-1 !text-[11px]">Complete</button>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    @if ($activities->isEmpty())
                        <tr><td colspan="10" class="text-center text-gray-400 py-8">No activities yet for this project.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
        @endif

        @if ($evaluationResponses > 0 && (auth()->user()->isAdmin() || auth()->user()->isSecretary()))
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 bg-gray-50/50 px-5 py-3">
                <p class="text-[11px] font-medium text-gray-400">
                    {{ $evaluationResponses }} anonymous evaluation {{ $evaluationResponses === 1 ? 'response' : 'responses' }} across this project.
                </p>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('projects.evaluation.csv', $program) }}" class="btn btn-ghost !px-2 !py-1 !text-[11px]">
                        <x-sc.icon name="download" class="h-3.5 w-3.5" /> Evaluation CSV
                    </a>
                    <a href="{{ route('projects.evaluation.pdf', $program) }}" target="_blank" rel="noopener" class="btn btn-ghost !px-2 !py-1 !text-[11px]">
                        <x-sc.icon name="download" class="h-3.5 w-3.5" /> Evaluation PDF
                    </a>
                </div>
            </div>
        @endif
    </div>
</div>