@extends('layouts.app')

@section('title', 'Dashboard')

@php
    $topAmount = max(1000, ...array_column($weeks, 'expected'), ...array_column($weeks, 'collected'));
    $magnitude = 10 ** floor(log10($topAmount / 3));
    $step = collect([1, 2, 2.5, 5, 10])->map(fn ($factor) => $factor * $magnitude)->first(fn ($size) => $size * 3 >= $topAmount);
    $slot = 750 / max(count($weeks), 1);
    $bar = min(45, $slot * 0.3);
    $collection = [
        'Collected Today' => $summary['collectedToday'],
        'Collected This Week' => $summary['collectedThisWeek'],
        'Collected This Month' => $summary['collectedThisMonth'],
        'Pending Remittance' => $summary['pendingRemittance'],
        'Outstanding Payments' => $summary['outstandingPayments'],
    ];
@endphp

@section('content')
    <form class="lk-toolbar lk-toolbar-line" method="GET" action="{{ route('dashboard') }}">
        <label class="lk-date">Date From: <input type="date" name="from" value="{{ $from->toDateString() }}" required></label>
        <label class="lk-date">Date To: <input type="date" name="to" value="{{ $to->toDateString() }}" required></label>
        <button class="lk-btn" type="submit">Filter</button>
        <div class="lk-toolbar-end">
            <button class="lk-btn lk-btn-outline" type="button" data-preview>Export PDF</button>
            <button class="lk-btn" type="button" data-bs-toggle="modal" data-bs-target="#report-modal">Generate Report</button>
        </div>
    </form>
    @if ($errors->any())
        <p class="lk-red" role="alert">{{ $errors->first() }}</p>
    @endif
    <div class="lk-stats">
        <div class="lk-stat">Total Active Borrowers<strong>{{ number_format($summary['activeBorrowers']) }}</strong></div>
        <div class="lk-stat">Total Active Loans<strong>{{ number_format($summary['activeLoans']) }}</strong></div>
        <div class="lk-stat lk-stat-dark">Remaining Balances<strong>{{ number_format($summary['remainingBalances'], 2) }}</strong></div>
        <div class="lk-stat lk-stat-brown">Outstanding Payments<strong>{{ number_format($summary['outstandingPayments'], 2) }}</strong></div>
    </div>
    <div class="lk-grid lk-grid-dashboard">
        <section class="lk-card">
            <h2 class="lk-heading">Payment and Collection Summary (Weekly)</h2>
            <svg class="lk-chart" viewBox="0 0 850 390" role="img" aria-label="Expected and collected payments per week">
                @foreach (range(0, 3) as $line)
                    <line x1="60" x2="840" y1="{{ 300 - $line * 87 }}" y2="{{ 300 - $line * 87 }}" stroke="#dddddd" stroke-width="1.5" />
                    <text x="50" y="{{ 306 - $line * 87 }}" text-anchor="end" fill="#555">{{ round($step * $line / 1000, 2) }}k</text>
                @endforeach
                @foreach ($weeks as $index => $week)
                    @php($center = 60 + $slot * ($index + 0.42))
                    @foreach (['expected' => '#9ccc9c', 'collected' => '#0a6a0a'] as $key => $color)
                        @php($height = $week[$key] / ($step * 3) * 261)
                        <rect x="{{ $key === 'expected' ? $center - $bar - 3 : $center + 3 }}" y="{{ 300 - $height }}" width="{{ $bar }}" height="{{ $height }}" fill="{{ $color }}"><title>{{ $week['label'] }} {{ $key }}: {{ number_format($week[$key], 2) }}</title></rect>
                    @endforeach
                    <text x="{{ $center }}" y="327" text-anchor="middle" fill="#333">{{ $week['label'] }}</text>
                @endforeach
                <rect x="285" y="360" width="15" height="14" fill="#9ccc9c" /><text x="306" y="374">Expected</text>
                <rect x="435" y="360" width="15" height="14" fill="#0a6a0a" /><text x="456" y="374">Collected</text>
            </svg>
        </section>
        <section class="lk-card">
            <h2 class="lk-heading">Collection Summary</h2>
            <table class="lk-table">
                <thead><tr><th scope="col">Summary</th><th scope="col">Amount</th></tr></thead>
                <tbody>
                    @foreach ($collection as $label => $amount)
                        <tr><td>{{ $label }}</td><td>{{ number_format($amount, 2) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </div>
@endsection

@push('modals')
    <x-report-modal :period="$from->format('m/d/Y').' – '.$to->format('m/d/Y')" :summary="[
        'Total Active Borrowers' => number_format($summary['activeBorrowers']),
        'Total Active Loans' => number_format($summary['activeLoans']),
        'Remaining Balances' => number_format($summary['remainingBalances'], 2),
        'Outstanding Payments' => number_format($summary['outstandingPayments'], 2),
        'Total Collected' => number_format(array_sum(array_column($weeks, 'collected')), 2),
        'Pending Remittance' => number_format($summary['pendingRemittance'], 2),
    ]" />
@endpush
