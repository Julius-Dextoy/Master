@extends('layouts.app')

@section('title', 'Record Counter Payment')

@section('content')
    <header class="d-flex align-items-center gap-3 mb-3">
        <x-icon name="receipt" style="width: 2.2rem; height: 2.4rem" />
        <div>
            <h2 class="lk-title text-body">Record Counter Payment</h2>
            <p class="lk-subtitle" style="font-size: .9rem">Record over-the-counter payments made by borrowers at the office.</p>
        </div>
    </header>
    <nav class="lk-toolbar mb-3" aria-label="Transactions">
        @foreach (['record' => 'Record Payment', 'history' => 'Payment History', 'daily-cash' => 'Daily Cash Report'] as $key => $label)
            <a @class(['lk-btn lk-tab-solid', 'active' => $tab === $key]) href="{{ route('transactions.index', $key) }}" @if ($tab === $key) aria-current="page" @endif>
                @if ($tab === $key)<x-icon name="receipt" />@endif {{ $label }}
            </a>
        @endforeach
    </nav>

    @if ($tab === 'record')
        <form class="lk-grid lk-grid-transaction lk-dense mb-3" id="payment-form" method="POST" action="{{ route('transactions.store') }}" enctype="multipart/form-data" data-loans="{{ $loans->toJson() }}" data-today="{{ today()->toDateString() }}" data-overdue-before="{{ App\Models\Setting::overdueBefore()->toDateString() }}" data-old-loan="{{ old('loan_id') }}">
            @csrf
            <input type="hidden" name="submission_key" value="{{ Str::uuid() }}">
            <section class="lk-card">
                <div class="lk-card-head"><x-icon name="user" /><div><h2 class="lk-heading">Borrower &amp; Loan</h2><p class="lk-subtitle">Search and select the borrower and loan.</p></div></div>
                <label class="lk-field"><span class="lk-label">Search Borrower</span><span class="lk-affix d-block"><input class="lk-input" type="search" placeholder="Search by name or Borrower ID" data-borrower-search><x-icon name="search" /></span></label>
                <label class="lk-field"><span class="lk-label">Borrower</span><select class="lk-input" data-borrower required></select></label>
                <label class="lk-field"><span class="lk-label">Loan</span><select class="lk-input" name="loan_id" data-loan required></select></label>
                <dl class="lk-panel lk-pairs mt-3">
                    <div><dt>Loan Status</dt><dd class="lk-pill" data-pay="status">—</dd></div>
                    <div><dt>Outstanding Balance</dt><dd data-pay="balance">—</dd></div>
                    <div><dt>Weekly Fee</dt><dd data-pay="fee">—</dd></div>
                    <div><dt>Next Due Date</dt><dd data-pay="due">—</dd></div>
                </dl>
            </section>
            <section class="lk-card">
                <div class="lk-card-head"><x-icon name="peso" /><div><h2 class="lk-heading">Payment Details</h2><p class="lk-subtitle">Enter the payment received at the counter.</p></div></div>
                <div class="lk-form-row">
                    <label class="lk-field"><span class="lk-label">Amount Paid (₱)</span><input class="lk-input" name="amount" type="number" min="0.01" step="0.01" value="{{ old('amount') }}" required></label>
                    <label class="lk-field"><span class="lk-label">Payment Date</span><input class="lk-input" name="date" type="date" value="{{ old('date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></label>
                </div>
                <label class="lk-field"><span class="lk-label">Payment Method</span><select class="lk-input" name="payment_method" required>
                    @foreach (App\Enums\PaymentMethod::atCounter() as $method)
                        <option value="{{ $method->value }}" @selected(old('payment_method') === $method->value)>{{ $method->label() }}</option>
                    @endforeach
                </select></label>
                <div class="lk-form-row">
                    <label class="lk-field"><span class="lk-label">Official Receipt No.</span><input class="lk-input" value="Assigned after saving" readonly></label>
                    <label class="lk-field"><span class="lk-label">Received By</span><input class="lk-input" value="{{ auth()->user()->username }}" readonly></label>
                </div>
                <label class="lk-field"><span class="lk-label">Remarks (optional)</span><textarea class="lk-input" name="remarks" rows="2" maxlength="250" placeholder="Add notes about this payment…">{{ old('remarks') }}</textarea></label>
                <label class="lk-field"><span class="lk-label">Receipt Attachment (optional, JPG, PNG, or PDF up to 5 MB)</span><input class="lk-input" name="receipt" type="file" accept=".jpg,.jpeg,.png,.pdf"></label>
                <div class="d-flex flex-wrap gap-4 mb-3">
                    <label class="lk-switch-label"><input class="lk-switch" type="checkbox" role="switch" name="print" value="1" checked> Print receipt after saving</label>
                    <label class="lk-switch-label"><input class="lk-switch" type="checkbox" role="switch" disabled> Send SMS confirmation (SMS gateway not connected)</label>
                </div>
                <button class="lk-btn" type="submit"><x-icon name="save" /> Save Payment</button>
                <button class="lk-btn lk-btn-outline ms-2" type="reset">Clear</button>
            </section>
            <section class="lk-card">
                <div class="lk-card-head"><x-icon name="summary" /><div><h2 class="lk-heading">Payment Summary</h2><p class="lk-subtitle">Preview of automatic updates.</p></div></div>
                <dl class="lk-panel lk-pairs">
                    <div><dt>Balance Before</dt><dd data-pay="balance">—</dd></div>
                    <div><dt>Amount Paid</dt><dd data-pay="paid">—</dd></div>
                </dl>
                <p class="lk-label mt-3">New Outstanding Balance</p>
                <p class="lk-title border-bottom pb-3 mb-2" data-pay="after">—</p>
                <dl class="lk-pairs">
                    <div><dt>Schedule Update</dt><dd data-pay="weeks">—</dd></div>
                    <div><dt>Next Due Date</dt><dd data-pay="nextDue">—</dd></div>
                    <div><dt>Loan Status After</dt><dd class="lk-pill" data-pay="statusAfter">—</dd></div>
                </dl>
                <p class="lk-panel lk-muted mt-3 mb-0"><strong>Note:</strong> Saving this payment automatically updates the loan balance and repayment schedule, generates the official receipt, and records the action in System Logs.</p>
            </section>
        </form>
    @endif

    <section class="lk-card lk-dense">
        <div class="lk-card-head mb-2">
            <x-icon name="clock" />
            <h2 class="lk-heading">{{ ['record' => 'Recent Counter Payments', 'history' => 'Payment History', 'daily-cash' => 'Daily Cash Report'][$tab] }}</h2>
            @if ($tab === 'history')
                <x-search server />
            @endif
        </div>
        <div class="lk-table-wrap">
            <table class="lk-table-plain">
                @if ($tab === 'daily-cash')
                    <thead><tr><th scope="col">Date</th><th scope="col">Payments</th><th scope="col">Total Collected</th><th scope="col">Received By</th></tr></thead>
                    <tbody>
                        @foreach ($dailyCash as $day)
                            <tr><td>{{ $day->date->format('m/d/Y') }}</td><td>{{ $day->payments }}</td><td>₱{{ number_format((float) $day->total, 2) }}</td><td>{{ $day->receiver?->username ?? '—' }}</td></tr>
                        @endforeach
                    </tbody>
                @else
                    <thead><tr><th scope="col">Receipt No.</th><th scope="col">Borrower</th><th scope="col">Loan No.</th><th class="lk-amount" scope="col">Amount</th><th scope="col">Date</th><th scope="col">Received By</th><th scope="col">Status</th><th class="text-center" scope="col">View</th></tr></thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <td>{{ $payment->reference_no }}</td>
                                <td>{{ $payment->loan->borrower->listName() }}</td>
                                <td>{{ $payment->loan->number() }}</td>
                                <td class="lk-amount">₱{{ number_format((float) $payment->amount, 2) }}</td>
                                <td>{{ $payment->date->format('m/d/Y') }}</td>
                                <td>{{ $payment->recordedBy() }}</td>
                                <td><span class="lk-pill">{{ ucfirst($payment->status) }}</span></td>
                                <td class="text-center"><button class="lk-btn p-1" type="button" data-bs-toggle="modal" data-bs-target="#payment-modal" data-values="{{ json_encode([
                                    'receipt' => $payment->reference_no, 'borrower' => $payment->loan->borrower->fullName(), 'loan' => $payment->loan->number(),
                                    'amount' => '₱'.number_format((float) $payment->amount, 2), 'date' => $payment->date->format('m/d/Y'), 'method' => $payment->payment_method->label(),
                                    'receiver' => $payment->recordedBy().', '.$payment->created_at->format('m/d/Y g:i A'), 'state' => ucfirst($payment->status), 'remarks' => $payment->remarks ?? '—',
                                    'print' => route('transactions.receipt', $payment), 'attachment' => $payment->receipt_file ? route('transactions.attachment', $payment) : null,
                                ]) }}" aria-label="View {{ $payment->reference_no }}"><x-icon name="eye" /></button></td>
                            </tr>
                        @endforeach
                    </tbody>
                @endif
            </table>
        </div>
        <x-empty :show="($dailyCash ?? $payments)->isEmpty()" />
        @if ($tab !== 'record')
            <x-pages :paginator="$dailyCash ?? $payments" />
        @endif
    </section>
@endsection

@push('modals')
    <x-modal id="payment-modal" title="Payment Details">
        <dl class="lk-form-row lk-doc-info mb-0">
            @foreach (['receipt' => 'Reference No.', 'borrower' => 'Borrower', 'loan' => 'Loan No.', 'amount' => 'Amount', 'date' => 'Date', 'method' => 'Payment Method', 'receiver' => 'Recorded By', 'state' => 'Status', 'remarks' => 'Remarks'] as $key => $label)
                <div><dt>{{ $label }}</dt><dd data-value="{{ $key }}"></dd></div>
            @endforeach
        </dl>
        <x-slot:footer>
            <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Close</button>
            <a class="lk-btn lk-btn-outline" data-link="attachment" target="_blank">View Attachment</a>
            <a class="lk-btn" data-link="print">Print Receipt</a>
        </x-slot:footer>
    </x-modal>
@endpush
