@extends('layouts.app')

@section('title', 'Official Receipt')

@section('content')
    <div class="lk-toolbar gap-2 mb-3 lk-no-print">
        <a class="lk-btn lk-btn-outline" href="{{ route('transactions.index') }}">Back to Transactions</a>
        <button class="lk-btn" type="button" data-print>Print Receipt</button>
    </div>
    <div class="lk-paper">
        <h2 class="lk-title">{{ Str::upper(App\Models\Setting::read('system_name')) }}</h2>
        <strong>Official Receipt {{ $payment->reference_no }}</strong>
        @if ($payment->status !== 'posted')
            <p class="lk-red m-0">{{ strtoupper($payment->status) }}</p>
        @endif
        <table class="lk-table">
            <tbody>
                @foreach ([
                    'Borrower' => $payment->loan->borrower->fullName(),
                    'Loan No.' => $payment->loan->number(),
                    'Amount Paid' => '₱'.number_format((float) $payment->amount, 2),
                    'Payment Date' => $payment->date->format('m/d/Y'),
                    'Payment Method' => $payment->payment_method->label(),
                    'Current Loan Balance' => '₱'.number_format((float) $payment->loan->balance, 2),
                    'Received By' => $payment->recordedBy(),
                    'Date Recorded' => $payment->created_at->format('m/d/Y g:i A'),
                ] as $label => $value)
                    <tr><td>{{ $label }}</td><td>{{ $value }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
