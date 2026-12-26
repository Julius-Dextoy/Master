@extends('layouts.app')

@section('title', 'Reminders')
@section('sample', 'yes')

@section('content')
    <nav @class(['lk-toolbar', 'lk-toolbar-line' => $tab === 'due-soon', 'mb-3' => $tab !== 'due-soon']) aria-label="Reminders">
        @foreach (['due-soon' => 'Due Soon ('.count($dueSoon).')', 'overdue' => 'Overdue ('.count($overdue).')', 'schedule' => 'Reminder Schedule'] as $key => $label)
            <a @class(['lk-btn', 'lk-btn-outline' => $tab !== $key]) href="{{ route('sms.reminders', $key) }}" @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    @if ($tab !== 'schedule')
        <div class="lk-table-wrap mb-3">
            <table @class(['lk-table', 'lk-table-bold' => $tab === 'due-soon'])>
                <thead><tr><th scope="col">Borrower</th><th scope="col">Loan No.</th><th scope="col">Amount Due</th><th scope="col">Due Date</th><th scope="col">{{ $tab === 'overdue' ? 'Days Overdue' : 'Due In' }}</th><th scope="col">Collector</th><th scope="col">Notification</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    @foreach ($tab === 'overdue' ? $overdue : $dueSoon as $payment)
                        <tr>
                            <td>{{ $payment['borrower'] }}</td><td>{{ $payment['loan'] }}</td><td>{{ $payment['amount'] }}</td><td>{{ $payment['date'] }}</td>
                            <td @class(['lk-status', 'lk-red' => $tab === 'overdue'])>{{ $payment['days'] }}</td>
                            <td>{{ $payment['collector'] }}</td>
                            <td @class(['lk-status', 'lk-orange' => $payment['notification'] === 'Pending', 'lk-green' => $payment['notification'] !== 'Pending'])>{{ $payment['notification'] }}</td>
                            <td><x-confirm-button class="lk-btn lk-btn-sm" title="Send Reminder" :message="'Send an SMS reminder to '.$payment['borrower'].' about '.$payment['loan'].'?'" action="Send Reminder">Send Reminder</x-confirm-button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    @if ($tab !== 'due-soon')
        <form class="lk-card" data-preview>
            <h2 class="lk-heading">Reminder Schedule</h2>
            <div class="d-flex flex-wrap align-items-end gap-4">
                <label class="lk-field" style="width: 20rem"><span class="lk-label">Send reminder (days before due)</span><input class="lk-input" name="reminder_days" type="number" min="1" value="3" required></label>
                <label class="lk-field" style="width: 20rem"><span class="lk-label">Mark as overdue after (days)</span><input class="lk-input" name="overdue_days" type="number" min="1" value="1" required></label>
                <fieldset class="lk-field">
                    <legend class="lk-label">Notify</legend>
                    @foreach (['Borrower (SMS)', 'Staff', 'Owner'] as $recipient)
                        <label class="me-3"><input type="checkbox" name="notify[]" value="{{ $recipient }}" style="accent-color: var(--lk-primary)" checked> {{ $recipient }}</label>
                    @endforeach
                </fieldset>
                <button class="lk-btn ms-auto mb-2" type="submit">Save Changes</button>
            </div>
        </form>
    @endif
@endsection
