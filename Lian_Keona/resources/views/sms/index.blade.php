@extends('layouts.app')

@section('title', 'SMS Module')

@php
    $icons = ['Matched' => '✔', 'Mismatch' => '●', 'Pending' => '◔'];
    $colors = ['Matched' => 'lk-green', 'Mismatch' => 'lk-red', 'Pending' => 'lk-orange'];
    $peso = fn ($amount) => $amount === null ? '—' : '₱'.number_format((float) $amount, 2);
@endphp

@section('content')
    <header class="lk-toolbar mb-2">
        <x-icon name="sms" class="lk-icon-upload" style="width: 2.4rem; height: 2.4rem" />
        <div>
            <h2 class="lk-title">SMS Module</h2>
            <p class="lk-subtitle" style="font-size: .9rem">Verify that the borrower's payment matches the collector's collected amount.</p>
        </div>
        <div class="lk-toolbar-end">
            <button class="lk-btn lk-btn-outline lk-btn-sm py-2 px-4" type="button" data-bs-toggle="modal" data-bs-target="#confirmation-modal">Record Borrower SMS</button>
            <a class="lk-btn lk-btn-outline lk-btn-sm py-2 px-4" href="{{ route('sms.logs') }}">Send SMS &amp; Logs</a>
            <a class="lk-btn lk-btn-outline lk-btn-sm py-2 px-4" href="{{ route('sms.reminders') }}">Reminders</a>
            <button class="lk-btn lk-btn-outline lk-btn-sm py-2 px-4" type="button" data-reload>⟳ Refresh</button>
        </div>
    </header>
    <div class="lk-grid lk-grid-sms">
        <div class="lk-dense">
            <form class="lk-card mb-3" method="GET" action="{{ route('sms.index') }}">
                <h2 class="lk-heading">Payment Confirmation</h2>
                <p class="lk-subtitle">Compare borrower payment with collector's collected amount.</p>
                <input type="hidden" name="from" value="{{ $from->toDateString() }}">
                <input type="hidden" name="to" value="{{ $to->toDateString() }}">
                <x-loan-picker :loans="$loans" name="loan" :selected="$loanId" />
                <button class="lk-btn w-100 mt-2" type="submit">Check Payment</button>
            </form>
            @if ($checked)
                @php($result = $checked->status())
                <section class="lk-card">
                    <h2 class="lk-heading {{ $colors[$result] }}">{{ $icons[$result] }} {{ ['Matched' => 'Payment Match!', 'Mismatch' => 'Payment Mismatch!', 'Pending' => 'Payment Pending'][$result] }}</h2>
                    <p class="lk-subtitle">{{ [
                        'Matched' => "The borrower's payment is the same as the collector's collected amount.",
                        'Mismatch' => "The borrower's payment is different from the collector's collected amount.",
                        'Pending' => 'The collector has not recorded a payment for this day yet.',
                    ][$result] }}</p>
                    <div class="row g-2">
                        <div class="col-6"><div class="lk-panel h-100 lk-muted">Borrower Payment<strong class="lk-title d-block" style="font-size: 1.4rem">{{ $peso($checked->amount) }}</strong>Received via SMS<br>{{ $checked->received_at->format('M j, Y · h:i A') }}</div></div>
                        <div class="col-6"><div class="lk-panel h-100 lk-muted">Collector Collected<strong class="lk-title d-block" style="font-size: 1.4rem">{{ $peso($checked->collected) }}</strong>Recorded by Collector<br>{{ $checked->collected_at?->format('M j, Y · h:i A') ?? '—' }}</div></div>
                    </div>
                    <p class="lk-panel mt-2 mb-0" style="color: var(--lk-header)">{{ match ($result) {
                        'Matched' => '✔ Amounts are consistent.',
                        'Mismatch' => 'Difference: '.$peso(abs($checked->amount - $checked->collected)),
                        default => 'Waiting for the collector.',
                    } }}</p>
                </section>
            @elseif ($loanId)
                <section class="lk-card">
                    <h2 class="lk-heading">No SMS recorded</h2>
                    <p class="lk-subtitle mb-0">No payment reported by SMS is recorded for this loan. Use Record Borrower SMS to add it.</p>
                </section>
            @endif
        </div>
        <div>
            <div class="lk-toolbar mb-2">
                @foreach (['All' => 'lk-count-light', 'Matched' => 'lk-count-green', 'Mismatch' => '', 'Pending' => 'lk-count-orange'] as $label => $class)
                    @php($isActive = $label === ($status ?? 'All'))
                    <a @class(['lk-btn lk-btn-sm py-2 px-4', 'active' => $isActive, 'lk-btn-outline' => ! $isActive]) href="{{ request()->fullUrlWithQuery(['status' => $label === 'All' ? null : $label, 'page' => null]) }}" @if ($isActive) aria-current="true" @endif>{{ $label }} <span class="lk-count {{ $class }}">{{ $counts[$label] }}</span></a>
                @endforeach
                <button class="lk-btn lk-btn-outline lk-btn-sm py-2 px-4 ms-auto" type="button" data-bs-toggle="modal" data-bs-target="#period-modal">{{ $from->format('M j, Y') }} – {{ $to->format('M j, Y') }}</button>
            </div>
            <div class="lk-table-wrap">
                <table class="lk-table lk-table-bold" style="font-size: 1.02rem">
                    <thead><tr><th scope="col">Date &amp; Time</th><th scope="col">Borrower</th><th scope="col">Loan Account</th><th scope="col">Borrower Payment</th><th scope="col">Collector Collected</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
                    <tbody>
                        @foreach ($matches as $match)
                            @php($result = $match->status())
                            <tr @class(['lk-row-mismatch' => $result === 'Mismatch', 'lk-row-pending' => $result === 'Pending'])>
                                <td>{{ $match->received_at->format('M j, Y') }}<br>{{ $match->received_at->format('h:i A') }}</td>
                                <td>{{ $match->loan->borrower->fullName() }}</td>
                                <td>{{ $match->loan->number() }}</td>
                                <td>{{ $peso($match->amount) }}</td>
                                <td>{{ $peso($match->collected) }}</td>
                                <td class="lk-status text-nowrap {{ $colors[$result] }}">{{ $icons[$result] }} {{ $result }}</td>
                                <td><button class="lk-btn lk-btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#match-modal" data-values="{{ json_encode([
                                    'borrower' => $match->loan->borrower->fullName(), 'loan' => $match->loan->number(),
                                    'date' => $match->received_at->format('M j, Y'), 'time' => $match->received_at->format('h:i A'),
                                    'paid' => $peso($match->amount), 'collected' => $peso($match->collected),
                                ]) }}">View</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-empty :show="$matches->isEmpty()" />
            <div class="d-flex justify-content-between align-items-start"><p class="lk-muted mt-2" style="font-size: .95rem">Showing {{ $matches->firstItem() ?? 0 }} - {{ $matches->lastItem() ?? 0 }} of {{ $matches->total() }}</p><x-pages :paginator="$matches" /></div>
        </div>
    </div>
@endsection

@push('modals')
    <x-modal id="match-modal" title="Payment Comparison">
        <dl class="lk-form-row lk-doc-info mb-0">
            @foreach (['borrower' => 'Borrower', 'loan' => 'Loan Account', 'date' => 'Date', 'time' => 'Time', 'paid' => 'Borrower Payment', 'collected' => 'Collector Collected'] as $key => $label)
                <div><dt>{{ $label }}</dt><dd data-value="{{ $key }}"></dd></div>
            @endforeach
        </dl>
        <x-slot:footer><button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Close</button></x-slot:footer>
    </x-modal>
    <x-modal id="confirmation-modal" title="Record Borrower SMS" :action="route('sms.confirm')" form>
        <p>Enter the payment that the borrower reported by SMS. It is compared with the collector's record of the same day.</p>
        <x-loan-picker :loans="$loans" name="loan_id" :selected="old('loan_id', $loanId)" />
        <label class="lk-field"><span class="lk-label">Borrower Payment (₱)</span><input class="lk-input" name="amount" type="number" min="0.01" step="0.01" value="{{ old('amount') }}" required></label>
        <label class="lk-field mb-0"><span class="lk-label">Date &amp; Time Received</span><input class="lk-input" name="received_at" type="datetime-local" max="{{ now()->format('Y-m-d\T23:59') }}" value="{{ old('received_at', now()->format('Y-m-d\TH:i')) }}" required></label>
        <x-slot:footer>
            <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Cancel</button>
            <button class="lk-btn" type="submit">Save</button>
        </x-slot:footer>
    </x-modal>
    <div class="modal fade lk-modal" id="period-modal" tabindex="-1" aria-labelledby="period-title" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="GET" action="{{ route('sms.index') }}">
                <div class="modal-header"><h2 class="modal-title" id="period-title">Select Period</h2><button class="lk-close" type="button" data-bs-dismiss="modal" aria-label="Close"><x-icon name="x" /></button></div>
                <div class="modal-body">
                    <input type="hidden" name="status" value="{{ $status }}">
                    <label class="lk-field"><span class="lk-label">From</span><input class="lk-input" name="from" type="date" value="{{ $from->toDateString() }}" required></label>
                    <label class="lk-field mb-0"><span class="lk-label">To</span><input class="lk-input" name="to" type="date" value="{{ $to->toDateString() }}" required></label>
                </div>
                <div class="modal-footer"><button class="lk-btn" type="submit">Show</button></div>
            </form>
        </div>
    </div>
@endpush
