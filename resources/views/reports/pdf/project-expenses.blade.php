{{-- Project expense report PDF (T-18), A4 portrait: summary, labor by worker, materials with markup. --}}
@extends('reports.pdf.layout', ['title' => __('Project expense report')])

@php($money = fn ($amount) => \App\Support\Money::format($amount))

@section('content')
    <h2>{{ __('Summary') }}</h2>
    <table style="width: 55%;">
        <tbody>
            <tr><td>{{ __('Labor') }}</td><td class="num">{{ $money($report['totals']['labor']) }}</td></tr>
            <tr><td>{{ __('Materials') }}</td><td class="num">{{ $money($report['totals']['materials']) }}</td></tr>
            <tr class="subtotal"><td>{{ __('Running expenses') }}</td><td class="num">{{ $money($report['totals']['running']) }}</td></tr>
            <tr><td>{{ __('Budget') }}</td><td class="num">{{ $report['project']->budget !== null ? $money($report['project']->budget) : __('No budget set') }}</td></tr>
            <tr><td>{{ __('Budget used') }}</td><td class="num">{{ $report['budget'] ? $report['budget']['percent'].'%' : '—' }}</td></tr>
        </tbody>
    </table>

    <h2>{{ __('Labor by worker') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('Employee No.') }}</th>
                <th>{{ __('Name') }}</th>
                <th class="num">{{ __('Attendance') }}</th>
                <th class="num">{{ __('Hours') }}</th>
                <th class="num">{{ __('Labor cost') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['laborByWorker'] as $row)
                <tr>
                    <td>{{ $row['user']->employee_no }}</td>
                    <td>{{ $row['user']->listName() }}</td>
                    <td class="num">{{ $row['attendances'] }}</td>
                    <td class="num">{{ $row['hours'] }}</td>
                    <td class="num">{{ $money($row['cost']) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">{{ __('No labor in these dates.') }}</td></tr>
            @endforelse
            <tr class="total">
                <td colspan="2">{{ __('Total labor') }}</td>
                <td class="num">{{ $report['laborTotals']['attendances'] }}</td>
                <td class="num">{{ $report['laborTotals']['hours'] }}</td>
                <td class="num">{{ $money($report['totals']['labor']) }}</td>
            </tr>
        </tbody>
    </table>

    <h2>{{ __('Materials') }}</h2>
    <table>
        <thead>
            <tr>
                <th>{{ __('Date') }}</th>
                <th>{{ __('Material') }}</th>
                <th class="num">{{ __('Quantity') }}</th>
                <th class="num">{{ __('Unit price') }}</th>
                <th class="num">{{ __('Subtotal') }}</th>
                <th class="num">{{ __('Markup') }}</th>
                <th class="num">{{ __('Total cost') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['materials'] as $entry)
                <tr>
                    <td>{{ $entry->entry_date->format('M j, Y') }}</td>
                    <td>{{ $entry->material->code }} · {{ $entry->material->name }}</td>
                    <td class="num">{{ $entry->quantity }} {{ $entry->material->unit }}</td>
                    <td class="num">{{ $money($entry->unit_price) }}</td>
                    <td class="num">{{ $money($entry->subtotal) }}</td>
                    <td class="num">{{ $money($entry->markup_amount) }} <span class="muted">({{ \App\Support\Settings::rateToPercent($entry->markup_rate) }}%)</span></td>
                    <td class="num">{{ $money($entry->total_cost) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">{{ __('No material purchases in these dates.') }}</td></tr>
            @endforelse
            <tr class="total">
                <td colspan="4">{{ __('Total materials') }}</td>
                <td class="num">{{ $money($report['materialTotals']['subtotal']) }}</td>
                <td class="num">{{ $money($report['materialTotals']['markup']) }}</td>
                <td class="num">{{ $money($report['materialTotals']['total']) }}</td>
            </tr>
        </tbody>
    </table>
@endsection
