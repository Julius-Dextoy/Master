@extends('layouts.app')

@section('title', 'System Settings')
@if ($tab !== 'logs')
    @section('sample', 'yes')
@endif

@php
    $cards = [
        ['General Information', 'Update your organization and system details.', [
            ['System Name', 'LIKRONA Lending System'],
            ['Organization Name', 'LIKRONA Financial Services'],
            ['Address', "Brgy. Poblacion, Municipality, Province\nPhilippines", 'type' => 'textarea'],
            ['Contact Number', '+62 912 345 6789'],
            ['Email Address', 'support@likrona.com', 'type' => 'email'],
        ]],
        ['Application Settings', 'Configure system behavior and preferences.', [
            ['Default Loan Term', ['Weekly']],
            ['Max Renewal Count', '3', 'type' => 'number'],
            ['Loan Interest Rate (%)', '5.00', 'type' => 'number', 'unit' => '%'],
            ['Currency', ['PHP (₱)']],
            ['Date Format', ['MM/DD/YYYY']],
            ['Time Zone', ['Asia/Manila (GMT+8)']],
        ]],
        ['Notification Settings', 'Manage how you receive system notifications.', [
            ['Loan Due Reminder', 'Notify before loan due date', 'type' => 'switch'],
            ['Payment Received', 'Notify when payment is recorded', 'type' => 'switch'],
            ['New User Registration', 'Notify when a new user registers', 'type' => 'switch'],
            ['System Updates', 'Notify about system maintenance', 'type' => 'switch'],
        ]],
        ['Security Settings', 'Manage password and access security.', [
            ['Minimum Password Length', '8', 'type' => 'number', 'unit' => 'characters'],
            ['Session Timeout', ['30 minutes', '60 minutes', '120 minutes']],
            ['Allow Multiple Login', 'Enable multiple device login', 'type' => 'inline-switch'],
        ]],
        ['User Interface Settings', 'Customize the appearance of the system.', [
            ['Theme', ['Light']],
            ['Sidebar Style', ['Modern']],
            ['Language', ['English']],
        ]],
    ];
@endphp

@section('content')
    <h2 class="lk-title" style="font-size: 1.42rem">System Settings</h2>
    <p class="lk-subtitle mb-2" style="font-size: .8rem">Manage system configurations, user preferences, and application settings.</p>
    <nav class="lk-toolbar mb-3" aria-label="System settings">
        @foreach (['general' => 'General Settings', 'backup' => 'Backup & Restore', 'logs' => 'System Logs'] as $key => $label)
            <a @class(['lk-btn lk-tab-solid', 'active' => $tab === $key]) style="font-size: .95rem" href="{{ route('settings.edit', $key) }}" @if ($tab === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($tab === 'general')
        <div class="lk-grid lk-grid-three lk-dense">
            @foreach ($cards as [$title, $description, $fields])
                <form class="lk-card" data-preview>
                    <h2 class="lk-heading">{{ $title }}</h2>
                    <p class="lk-subtitle">{{ $description }}</p>
                    @foreach ($fields as $field)
                        @php([$label, $value] = $field)
                        @php($type = $field['type'] ?? 'text')
                        @if ($type === 'switch')
                            <label class="d-flex align-items-center justify-content-between mb-2"><span><strong>{{ $label }}</strong><small class="d-block lk-muted">{{ $value }}</small></span><input class="lk-switch" type="checkbox" role="switch" checked></label>
                        @elseif ($type === 'inline-switch')
                            <label class="lk-switch-label mb-3"><input class="lk-switch" type="checkbox" role="switch" checked> {{ $label }} · {{ $value }}</label>
                        @else
                            <label class="lk-field"><span class="lk-label">{{ $label }}</span>
                                @if (is_array($value))
                                    <select class="lk-input">
                                        @foreach ($value as $option)
                                            <option>{{ $option }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($type === 'textarea')
                                    <textarea class="lk-input fw-normal" rows="2">{{ $value }}</textarea>
                                @else
                                    <span class="lk-affix d-block"><input class="lk-input" type="{{ $type }}" value="{{ $value }}" @if ($type === 'number') min="0" step="any" @endif required>@isset($field['unit'])<span class="pe-3">{{ $field['unit'] }}</span>@endisset</span>
                                @endif
                            </label>
                        @endif
                    @endforeach
                    <button class="lk-btn mt-1" type="submit">Save Changes</button>
                </form>
            @endforeach
            <section class="lk-card">
                <h2 class="lk-heading">System Information</h2>
                <p class="lk-subtitle">View current system details and version.</p>
                <dl class="lk-panel lk-pairs">
                    <div><dt>System Name</dt><dd>LIKRONA Lending System</dd></div>
                    <div><dt>Version</dt><dd>v1.0.0</dd></div>
                    <div><dt>Build Date</dt><dd>September 17, 2026</dd></div>
                    <div><dt>Database</dt><dd class="lk-green">● Connected</dd></div>
                    <div><dt>Server</dt><dd class="lk-green">● Online</dd></div>
                </dl>
            </section>
        </div>
    @elseif ($tab === 'backup')
        <div class="lk-grid lk-grid-three lk-dense">
            <form class="lk-card" data-preview>
                <h2 class="lk-heading">Create Backup</h2>
                <p class="lk-subtitle">Save a copy of the system database.</p>
                <button class="lk-btn" type="submit">Create Backup</button>
            </form>
            <form class="lk-card" data-preview>
                <h2 class="lk-heading">Restore Backup</h2>
                <p class="lk-subtitle">Replace the current data with a backup file.</p>
                <label class="lk-field"><span class="lk-label">Backup File</span><input class="lk-input" type="file" accept=".sql,.zip" required></label>
                <button class="lk-btn" type="submit">Restore</button>
            </form>
        </div>
    @else
        <div class="lk-table-wrap">
            <table class="lk-table lk-table-bold">
                <thead><tr><th scope="col">Date &amp; Time</th><th scope="col">User</th><th scope="col">Action</th><th scope="col">Description</th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr><td>{{ $log->date_time->format('m/d/Y g:i A') }}</td><td>{{ $log->user?->username ?? '—' }}</td><td>{{ $log->action }}</td><td>{{ $log->description }}</td></tr>
                    @empty
                        <tr><td colspan="4">No system activity has been recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
@endsection
