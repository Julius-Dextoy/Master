@extends('layouts.app')

@section('title', 'SMS Module')
@section('sample', 'yes')

@section('content')
    <header class="lk-toolbar mb-2">
        <x-icon name="sms" class="lk-icon-upload" style="width: 2.4rem; height: 2.4rem" />
        <div>
            <h2 class="lk-title">SMS Module</h2>
            <p class="lk-subtitle" style="font-size: .9rem">Verify that the borrower's payment matches the collector's collected amount.</p>
        </div>
        <div class="lk-toolbar-end">
            <a class="lk-btn lk-btn-outline lk-btn-sm py-2 px-4" href="{{ route('sms.reminders') }}">Reminders</a>
            <button class="lk-btn lk-btn-outline lk-btn-sm py-2 px-4" type="button" data-reload>⟳ Refresh</button>
        </div>
    </header>
    <div class="lk-grid lk-grid-sms" data-filter-area>
        <div class="lk-dense">
            <form class="lk-card mb-3" data-preview>
                <h2 class="lk-heading">Payment Confirmation</h2>
                <p class="lk-subtitle">Compare borrower payment with collector's collected amount.</p>
                <label class="lk-field"><span class="lk-label">Select Borrower</span><select class="lk-input" name="borrower"><option>Jennifer Amorin</option></select></label>
                <label class="lk-field"><span class="lk-label">Loan Account</span><select class="lk-input" name="loan"><option>LN-2025-0012</option></select></label>
                <button class="lk-btn w-100 mt-2" type="submit">Check Payment</button>
            </form>
            <section class="lk-card">
                <h2 class="lk-heading lk-green">✔ Payment Match!</h2>
                <p class="lk-subtitle">The borrower's payment is the same as the collector's collected amount.</p>
                <div class="row g-2">
                    @foreach (['Borrower Payment' => 'Received via SMS', 'Collector Collected' => 'Recorded by Collector'] as $label => $source)
                        <div class="col-6"><div class="lk-panel h-100 lk-muted">{{ $label }}<strong class="lk-title d-block" style="font-size: 1.4rem">₱2,500.00</strong>{{ $source }}<br>Apr 26, 2025 · 10:24 AM</div></div>
                    @endforeach
                </div>
                <p class="lk-panel mt-2 mb-0" style="color: var(--lk-header)">✔ Amounts are consistent.</p>
            </section>
        </div>
        <div>
            <div class="lk-toolbar mb-2" data-filter-group>
                @foreach ([['All', '', 24, 'lk-count-light'], ['Matched', 'Matched', 20, 'lk-count-green'], ['Mismatch', 'Mismatch', 2, ''], ['Pending', 'Pending', 2, 'lk-count-orange']] as [$label, $value, $count, $class])
                    <button @class(['lk-btn lk-btn-sm py-2 px-4', 'active' => $loop->first, 'lk-btn-outline' => ! $loop->first]) type="button" data-filter-value="{{ $value }}">{{ $label }} <span class="lk-count {{ $class }}">{{ $count }}</span></button>
                @endforeach
                <button class="lk-btn lk-btn-outline lk-btn-sm py-2 px-4 ms-auto" type="button" data-preview>Apr 1, 2025 – Apr 30, 2025</button>
            </div>
            <div class="lk-table-wrap">
                <table class="lk-table lk-table-bold" style="font-size: 1.02rem">
                    <thead><tr><th scope="col">Date &amp; Time</th><th scope="col">Borrower</th><th scope="col">Loan Account</th><th scope="col">Borrower Payment</th><th scope="col">Collector Collected</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
                    <tbody>
                        @foreach ($matches as $match)
                            <tr @class(['lk-row-mismatch' => $match['status'] === 'Mismatch', 'lk-row-pending' => $match['status'] === 'Pending'])>
                                <td>{{ $match['date'] }}<br>{{ $match['time'] }}</td>
                                <td>{{ $match['borrower'] }}</td>
                                <td>{{ $match['loan'] }}</td>
                                <td>{{ $match['paid'] }}</td>
                                <td>{{ $match['collected'] }}</td>
                                <td @class(['lk-status text-nowrap', 'lk-green' => $match['status'] === 'Matched', 'lk-red' => $match['status'] === 'Mismatch', 'lk-orange' => $match['status'] === 'Pending'])>{{ ['Matched' => '✔', 'Mismatch' => '●', 'Pending' => '◔'][$match['status']] }} {{ $match['status'] }}</td>
                                <td><button class="lk-btn lk-btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#match-modal" data-values="{{ json_encode($match) }}">View</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-empty />
            <div class="d-flex justify-content-between align-items-start"><p class="lk-muted mt-2" style="font-size: .95rem">Showing 1 - {{ count($matches) }} of 24</p><x-pages :count="5" :current="1" :arrows="false" /></div>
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
@endpush
