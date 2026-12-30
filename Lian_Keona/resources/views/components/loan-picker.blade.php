@props(['loans', 'name', 'selected' => null])
{{-- Choosing a borrower leaves only the loans of that borrower in the second list. --}}
@php($chosen = collect($loans)->firstWhere('id', (int) $selected))
<div data-loan-picker>
    <label class="lk-field"><span class="lk-label">Select Borrower</span>
        <select class="lk-input" data-picker-borrower required>
            <option value="">Select…</option>
            @foreach (collect($loans)->pluck('borrower', 'borrower_id')->sort() as $id => $borrower)
                <option value="{{ $id }}" @selected($id === ($chosen['borrower_id'] ?? null))>{{ $borrower }} ({{ $id }})</option>
            @endforeach
        </select>
    </label>
    <label class="lk-field"><span class="lk-label">Loan Account</span>
        <select class="lk-input" name="{{ $name }}" data-picker-loan required>
            <option value="">Select…</option>
            @foreach ($loans as $loan)
                <option value="{{ $loan['id'] }}" data-borrower="{{ $loan['borrower_id'] }}" @selected($loan['id'] === ($chosen['id'] ?? null))>{{ $loan['number'] }}</option>
            @endforeach
        </select>
    </label>
</div>
