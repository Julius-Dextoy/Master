@extends('layouts.app')

@section('title', 'Collector Concern Reports')

@section('content')
    <h2 class="lk-title mb-2">Collector Concern Reports</h2>
    <div>
        <div class="lk-toolbar lk-toolbar-line">
            <x-filter label="Filter By Status" :options="['Pending', 'Reviewed', 'Resolved']" param="status" />
            <x-filter label="Filter By Collector" :options="$collectorNames" param="collector" />
            <x-search server />
        </div>
        <div class="lk-table-wrap">
            <table class="lk-table">
                <thead><tr><th scope="col">Date</th><th scope="col">Collector</th><th scope="col">Borrower</th><th scope="col">Concern</th><th scope="col">Remarks</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    @foreach ($concerns as $concern)
                        <tr>
                            <td>{{ $concern->created_at->format('m/d/Y') }}</td>
                            <td>{{ $concern->collector->fullName() }}</td>
                            <td>{{ $concern->loan->borrower->fullName() }}</td>
                            <td>{{ $concern->concern_type }}</td>
                            <td>{{ Str::limit($concern->remarks, 60) }}</td>
                            <td @class(['lk-status', 'lk-orange' => $concern->status === 'Pending', 'lk-green' => $concern->status !== 'Pending'])>{{ $concern->status }}</td>
                            <td>
                                <div class="lk-actions">
                                    <button class="lk-icon-btn lk-icon-eye" type="button" data-bs-toggle="modal" data-bs-target="#concern-modal" data-action="{{ route('concerns.update', $concern) }}" data-method="PUT" data-values="{{ json_encode([
                                        'id' => $concern->number(), 'reported' => $concern->created_at->format('m/d/Y, g:i A'), 'status' => $concern->status, 'collector' => $concern->collector->fullName(),
                                        'borrower' => $concern->loan->borrower->fullName(), 'loan' => $concern->loan->number(), 'concern' => $concern->concern_type, 'remarks' => $concern->remarks, 'notes' => $concern->admin_notes ?? '',
                                    ]) }}" aria-label="View {{ $concern->number() }}"><x-icon name="eye" /></button>
                                    @if ($concern->status === 'Pending')
                                        <x-confirm-button class="lk-btn lk-btn-sm" title="Mark Reviewed" :message="'Mark concern report '.$concern->number().' as Reviewed?'" action="Mark Reviewed" :url="route('concerns.update', [$concern, 'status' => 'Reviewed'])" method="PUT">Mark Reviewed</x-confirm-button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-empty :show="$concerns->isEmpty()" />
        <x-pages :paginator="$concerns" />
    </div>
@endsection

@push('modals')
    <x-modal id="concern-modal" style="--lk-modal-top: 6.9rem; --lk-modal-width: 56rem" title="Concern Report Details" form>
        <dl class="lk-form-row lk-doc-info mb-0" style="grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr))">
            @foreach (['id' => 'Report ID', 'reported' => 'Date Reported', 'status' => 'Status', 'collector' => 'Collector', 'borrower' => 'Borrower', 'loan' => 'Loan No.'] as $key => $label)
                <div><dt>{{ $label }}</dt><dd data-value="{{ $key }}" @class(['lk-status' => $key === 'status'])></dd></div>
            @endforeach
        </dl>
        <dl class="lk-doc-info mb-0">
            <dt>Concern Type</dt><dd data-value="concern"></dd>
            <dt>Collector's Remarks</dt><dd data-value="remarks"></dd>
        </dl>
        <label class="lk-field mb-0"><span class="lk-label">Admin / Owner Notes</span><textarea class="lk-input" name="notes" data-value="notes" rows="3" maxlength="250"></textarea></label>
        <x-slot:footer>
            <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Close</button>
            <button class="lk-btn" type="submit" name="status" value="Reviewed" data-show-when="Pending">Mark Reviewed</button>
            <button class="lk-btn" type="submit" name="status" value="Resolved" data-show-when="Pending,Reviewed">Mark Resolved</button>
        </x-slot:footer>
    </x-modal>
@endpush
