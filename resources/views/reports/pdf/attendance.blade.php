{{-- Attendance report PDF (T-18), A4 landscape: attendance only (no hours or costs), by date and employee. --}}
@extends('reports.pdf.layout', ['title' => __('Attendance report')])

@section('content')
    <table>
        <thead>
            <tr>
                <th>{{ __('Date') }}</th>
                <th>{{ __('Employee No.') }}</th>
                <th>{{ __('Name') }}</th>
                <th>{{ __('Project') }}</th>
                <th>{{ __('In') }}</th>
                <th>{{ __('Out') }}</th>
                <th>{{ __('Status') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['attendances'] as $attendance)
                <tr>
                    <td>{{ $attendance->work_date->format('M j, Y') }}</td>
                    <td>{{ $attendance->user->employee_no }}</td>
                    <td>{{ $attendance->user->listName() }}</td>
                    <td>{{ $attendance->project->code }} · {{ $attendance->project->name }}</td>
                    <td>{{ $attendance->clock_in_at->format('g:i A') }}</td>
                    <td>
                        @if ($attendance->clock_out_at)
                            {{ $attendance->clock_out_at->format('g:i A') }}@if ($attendance->clockOutDayOffset() > 0) <span class="muted">(+{{ $attendance->clockOutDayOffset() }}d)</span>@endif
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td>{{ __($attendance->statusLabel()) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="muted">{{ __('No attendance in these dates.') }}</td>
                </tr>
            @endforelse
            <tr class="total">
                <td colspan="7">{{ __('Total: :count attendance', ['count' => $report['attendances']->count()]) }}</td>
            </tr>
        </tbody>
    </table>

    <p class="muted" style="margin-top: 8px;">{{ __('Void attendance is left out.') }}</p>
@endsection
