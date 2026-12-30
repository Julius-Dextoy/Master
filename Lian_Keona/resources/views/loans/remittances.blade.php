@extends('layouts.app')

@section('title', 'Remittances')

@section('content')
    <h2 class="lk-title">Remittances</h2>
    <nav class="lk-subtitle" aria-label="Breadcrumb">/<a class="lk-muted text-decoration-none" href="{{ route('loans.index') }}">Manage Loans</a>/Remittances</nav>
    <div class="lk-toolbar my-3">
        <x-filter label="Filter By Status" :options="App\Http\Controllers\RemittanceController::STATUSES" param="status" solid />
    </div>
    <div class="lk-table-wrap">
        <table class="lk-table lk-table-bold">
            <thead><tr><th scope="col">Date</th><th scope="col">Collector</th><th scope="col">Remitted Amount</th><th scope="col">Unremitted Collections</th><th scope="col">Left to Remit</th><th scope="col">Remarks</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
            <tbody>
                @foreach ($remittances as $remittance)
                    @php($isPending = $remittance->status === 'Pending')
                    @php($expected = round($remittance->collected - $remittance->remitted, 2))
                    @php($left = round($expected - $remittance->amount, 2))
                    <tr>
                        <td>{{ $remittance->remittance_date->format('m/d/Y') }}</td>
                        <td>{{ $remittance->collector->fullName() }}</td>
                        <td>{{ number_format((float) $remittance->amount, 2) }}</td>
                        <td>{{ $isPending ? number_format($expected, 2) : '—' }}</td>
                        <td @class(['lk-status', 'lk-green' => $isPending && $left === 0.0, 'lk-orange' => $isPending && $left > 0, 'lk-red' => $isPending && $left < 0])>{{ $isPending ? number_format($left, 2) : '—' }}</td>
                        <td>{{ $remittance->remarks ?? '—' }}</td>
                        <td @class(['lk-status', 'lk-orange' => $isPending, 'lk-green' => $remittance->status === 'Verified', 'lk-red' => $remittance->status === 'Rejected'])>{{ $remittance->status }}</td>
                        <td>
                            @if ($isPending)
                                <div class="lk-actions gap-1">
                                    @foreach (['Verified' => 'Verify', 'Rejected' => 'Reject'] as $status => $action)
                                        <button @class(['lk-btn lk-btn-sm', 'lk-btn-danger' => $status === 'Rejected']) type="button" data-bs-toggle="modal" data-bs-target="#{{ strtolower($action) }}-remittance-modal" data-action="{{ route('remittances.verify', $remittance) }}" data-method="PUT"
                                            data-values="{{ json_encode(['amount' => '₱'.number_format((float) $remittance->amount, 2), 'collector' => $remittance->collector->fullName()]) }}">{{ $action }}</button>
                                    @endforeach
                                </div>
                            @else
                                {{ $remittance->verifier?->username }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <x-empty :show="$remittances->isEmpty()" />
    <x-pages :paginator="$remittances" />
@endsection

@push('modals')
    @foreach (['verify' => ['Verify Remittance', 'Verified'], 'reject' => ['Reject Remittance', 'Rejected']] as $key => [$title, $status])
        <x-modal :id="$key.'-remittance-modal'" :title="$title" :action="route('loans.remittances')" method="PUT" form>
            <input type="hidden" name="status" value="{{ $status }}">
            <p>{{ $status === 'Verified' ? 'Confirm that you received' : 'Reject the remittance of' }} <strong data-value="amount"></strong> from <strong data-value="collector"></strong>.</p>
            <label class="lk-field mb-0"><span class="lk-label">Remarks{{ $status === 'Rejected' ? ' *' : '' }}</span><textarea class="lk-input fw-normal" name="remarks" rows="3" maxlength="250" @required($status === 'Rejected')></textarea></label>
            <x-slot:footer>
                <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Cancel</button>
                <button class="lk-btn" type="submit">{{ $title }}</button>
            </x-slot:footer>
        </x-modal>
    @endforeach
@endpush
