@extends('layouts.app')

@section('title', 'SMS Logs')

@section('content')
    <div class="lk-toolbar lk-toolbar-line">
        <a class="lk-btn lk-btn-outline" href="{{ route('sms.index') }}">Back</a>
        <button class="lk-btn" type="button" data-bs-toggle="modal" data-bs-target="#send-modal" @disabled(! $isConnected)>+ Send SMS</button>
        <form class="lk-toolbar-end d-flex flex-nowrap gap-2" method="GET" action="{{ route('sms.logs') }}">
            <input class="lk-input" name="date" type="date" value="{{ $date }}" aria-label="Date">
            <button class="lk-btn" type="submit">Filter</button>
        </form>
    </div>
    @unless ($isConnected)
        <p class="lk-alert" role="note">The SMS gateway is not connected yet, so no SMS is sent. Reminders and payment confirmations still go to the Borrower app.</p>
    @endunless
    <div class="lk-table-wrap">
        <table class="lk-table lk-table-bold">
            <thead><tr><th scope="col">Date &amp; Time</th><th scope="col">Borrower</th><th scope="col">Mobile Number</th><th scope="col">Type</th><th scope="col">Message</th><th scope="col">Delivery Status</th></tr></thead>
            <tbody>
                @foreach ($messages as $sms)
                    <tr>
                        <td>{{ $sms->created_at->format('m/d/Y g:i A') }}</td>
                        <td>{{ $sms->borrower?->fullName() ?? '—' }}</td>
                        <td>{{ $sms->contact_no }}</td>
                        <td>{{ App\Models\Notification::LABELS[$sms->type] ?? $sms->type }}</td>
                        <td>{{ $sms->message }}</td>
                        <td @class(['lk-status', 'lk-green' => $sms->status === 'sent', 'lk-orange' => $sms->status === 'pending', 'lk-red' => $sms->status === 'failed'])>{{ ucfirst($sms->status) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <x-empty :show="$messages->isEmpty()" />
    <x-pages :paginator="$messages" />
@endsection

@push('modals')
    <x-modal id="send-modal" title="Send SMS" :action="route('sms.send')" form>
        <label class="lk-field"><span class="lk-label">Borrowers (hold Ctrl to choose more than one)</span>
            <select class="lk-input" name="borrowers[]" size="8" style="height: auto" multiple required>
                @foreach ($borrowers as $id => $name)
                    <option value="{{ $id }}" @selected(in_array((string) $id, (array) old('borrowers', []), true))>{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <label class="lk-field mb-0"><span class="lk-label">Message (more than 160 characters is charged as two SMS)</span><textarea class="lk-input fw-normal" name="message" rows="4" maxlength="247" required>{{ old('message') }}</textarea></label>
        <x-slot:footer>
            <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Cancel</button>
            <button class="lk-btn" type="submit">Send SMS</button>
        </x-slot:footer>
    </x-modal>
@endpush
