@extends('layouts.app')

@section('title', 'Reminders')

@section('content')
    <nav @class(['lk-toolbar', 'lk-toolbar-line' => $tab === 'due-soon', 'mb-3' => $tab !== 'due-soon']) aria-label="Reminders">
        @foreach (['due-soon' => "Due Soon ({$dueSoonCount})", 'overdue' => "Overdue ({$overdueCount})", 'schedule' => 'Reminder Schedule'] as $key => $label)
            <a @class(['lk-btn', 'lk-btn-outline' => $tab !== $key]) href="{{ route('sms.reminders', $key) }}" @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    @if ($loans !== null)
        <div class="lk-table-wrap mb-3">
            <table @class(['lk-table', 'lk-table-bold' => $tab === 'due-soon'])>
                <thead><tr><th scope="col">Borrower</th><th scope="col">Loan No.</th><th scope="col">Amount Due</th><th scope="col">Due Date</th><th scope="col">{{ $tab === 'overdue' ? 'Days Overdue' : 'Due In' }}</th><th scope="col">Collector</th><th scope="col">Notification</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    @forelse ($loans as $loan)
                        @php($days = (int) today()->diffInDays($loan->due_date))
                        @php($schedule = $loan->schedules->first())
                        @php($isSent = $loan->borrower->user_id !== null && $loan->notifications->contains(fn ($notification) => $notification->user_id === $loan->borrower->user_id && $notification->due_date?->isSameDay($loan->due_date) && $notification->type === ($tab === 'overdue' ? 'overdue' : 'due-date')))
                        @php($sms = $loan->notifications->where('channel', 'sms')->filter(fn ($notification) => $notification->due_date?->isSameDay($loan->due_date) && $notification->type === ($tab === 'overdue' ? 'overdue' : 'due-date'))->last())
                        <tr>
                            <td>{{ $loan->borrower->fullName() }}</td><td>{{ $loan->number() }}</td><td>{{ number_format($schedule ? $schedule->amount_due - $schedule->amount_paid : 0, 2) }}</td><td>{{ $loan->due_date->format('m/d/Y') }}</td>
                            <td @class(['lk-status', 'lk-red' => $tab === 'overdue'])>{{ match (true) {
                                $tab === 'overdue' => abs($days).' '.Str::plural('day', abs($days)),
                                $days < 0 => abs($days).' '.Str::plural('day', abs($days)).' ago',
                                $days === 0 => 'Today',
                                $days === 1 => 'Tomorrow',
                                default => "In {$days} days",
                            } }}</td>
                            <td>{{ $loan->collector?->fullName() ?? '—' }}</td>
                            <td @class(['lk-status', 'lk-orange' => ! $isSent && $sms?->status !== 'sent', 'lk-green' => $isSent || $sms?->status === 'sent'])>{{ implode(', ', array_filter([$sms ? 'SMS '.ucfirst($sms->status) : null, $isSent ? 'App Sent' : null])) ?: 'Pending' }}</td>
                            <td><x-confirm-button class="lk-btn lk-btn-sm" title="Send Reminder" :message="'Send a reminder to '.$loan->borrower->fullName().' about '.$loan->number().'?'" action="Send Reminder" :url="route('sms.remind', $loan)">Send Reminder</x-confirm-button></td>
                        </tr>
                    @empty
                        <tr><td colspan="8">{{ $tab === 'overdue' ? 'No loans are overdue.' : 'No payments are due soon.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-pages :paginator="$loans" />
    @endif
    @if ($tab !== 'due-soon')
        <form class="lk-card" method="POST" action="{{ route('settings.reminders') }}">
            @csrf
            @method('PUT')
            <h2 class="lk-heading">Reminder Schedule</h2>
            <div class="d-flex flex-wrap align-items-end gap-4">
                <label class="lk-field" style="width: 20rem"><span class="lk-label">Send reminder (days before due)</span><input class="lk-input" name="reminder_days" type="number" min="1" max="30" value="{{ old('reminder_days', $settings['reminder_days']) }}" required></label>
                <label class="lk-field" style="width: 20rem"><span class="lk-label">Mark as overdue after (days)</span><input class="lk-input" name="overdue_days" type="number" min="1" max="30" value="{{ old('overdue_days', $settings['overdue_days']) }}" required></label>
                <fieldset class="lk-field">
                    <legend class="lk-label">Notify</legend>
                    @foreach (['remind_borrower' => 'Borrower (SMS)', 'remind_staff' => 'Staff', 'remind_owner' => 'Owner'] as $name => $recipient)
                        <label class="me-3"><input type="checkbox" name="{{ $name }}" value="1" style="accent-color: var(--lk-primary)" @checked($settings[$name] === '1')> {{ $recipient }}</label>
                    @endforeach
                </fieldset>
                <button class="lk-btn ms-auto mb-2" type="submit">Save Changes</button>
            </div>
        </form>
    @endif
@endsection
