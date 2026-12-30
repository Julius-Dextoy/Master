@extends('layouts.app')

@section('title', 'System Settings')

@php
    /* Fields without a name have a single choice, so there is nothing to save. */
    $cards = [
        ['general', 'General Information', 'Update your organization and system details.', [
            ['System Name', 'name' => 'system_name'],
            ['Organization Name', 'name' => 'organization_name'],
            ['Address', 'name' => 'address', 'type' => 'textarea'],
            ['Contact Number', 'name' => 'contact_number'],
            ['Email Address', 'name' => 'email', 'type' => 'email'],
        ]],
        ['application', 'Application Settings', 'Configure system behavior and preferences.', [
            ['Default Loan Term', 'options' => ['Weekly']],
            ['Max Renewal Count', 'name' => 'max_renewals', 'type' => 'number', 'step' => 1],
            ['Loan Interest Rate (%)', 'name' => 'interest_rate', 'type' => 'number', 'unit' => '%'],
            ['Currency', 'options' => ['PHP (₱)']],
            ['Date Format', 'options' => ['MM/DD/YYYY']],
            ['Time Zone', 'options' => ['Asia/Manila (GMT+8)']],
        ]],
        ['notifications', 'Notification Settings', 'Manage how you receive system notifications.', [
            ['Loan Due Reminder', 'name' => 'notify_due', 'hint' => 'Notify before loan due date', 'type' => 'switch'],
            ['Payment Received', 'name' => 'notify_payment', 'hint' => 'Notify when payment is recorded', 'type' => 'switch'],
            ['New User Registration', 'name' => 'notify_new_user', 'hint' => 'Notify when a new user registers', 'type' => 'switch'],
            ['System Updates', 'hint' => 'Notify about system maintenance (not available yet)', 'type' => 'switch'],
        ]],
        ['security', 'Security Settings', 'Manage password and access security.', [
            ['Minimum Password Length', 'name' => 'min_password_length', 'type' => 'number', 'step' => 1, 'unit' => 'characters'],
            ['Session Timeout', 'name' => 'session_timeout', 'options' => collect(App\Http\Requests\SaveSettingsRequest::SESSION_TIMEOUTS)->mapWithKeys(fn ($minutes) => [$minutes => "{$minutes} minutes"])->all()],
            ['Allow Multiple Login', 'name' => 'allow_multiple_login', 'hint' => 'Enable multiple device login', 'type' => 'inline-switch'],
        ]],
        [null, 'User Interface Settings', 'Customize the appearance of the system.', [
            ['Theme', 'options' => ['Light']],
            ['Sidebar Style', 'options' => ['Modern']],
            ['Language', 'options' => ['English']],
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
            @foreach ($cards as [$section, $title, $description, $fields])
                <form class="lk-card" method="POST" action="{{ route('settings.update') }}" @unless ($section) data-preview @endunless>
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="section" value="{{ $section }}">
                    <h2 class="lk-heading">{{ $title }}</h2>
                    <p class="lk-subtitle">{{ $description }}</p>
                    @foreach ($fields as $field)
                        @php($label = $field[0])
                        @php($name = $field['name'] ?? null)
                        @php($type = $field['type'] ?? 'text')
                        @php($value = $name ? (old('section') === $section ? old($name) : $settings[$name]) : null)
                        @if ($type === 'switch')
                            <label class="d-flex align-items-center justify-content-between mb-2"><span><strong>{{ $label }}</strong><small class="d-block lk-muted">{{ $field['hint'] }}</small></span><input class="lk-switch" type="checkbox" role="switch" name="{{ $name }}" value="1" @checked($value === '1') @disabled(! $name)></label>
                        @elseif ($type === 'inline-switch')
                            <label class="lk-switch-label mb-3"><input class="lk-switch" type="checkbox" role="switch" name="{{ $name }}" value="1" @checked($value === '1')> {{ $label }} · {{ $field['hint'] }}</label>
                        @else
                            <label class="lk-field"><span class="lk-label">{{ $label }}</span>
                                @isset($field['options'])
                                    <select class="lk-input" @if ($name) name="{{ $name }}" @endif>
                                        @foreach ($field['options'] as $key => $option)
                                            <option value="{{ $key }}" @selected((string) $key === $value)>{{ $option }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($type === 'textarea')
                                    <textarea class="lk-input fw-normal" name="{{ $name }}" rows="2" maxlength="250" required>{{ $value }}</textarea>
                                @else
                                    <span class="lk-affix d-block"><input class="lk-input" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" @if ($type === 'number') min="0" step="{{ $field['step'] ?? '0.01' }}" @endif required>@isset($field['unit'])<span class="pe-3">{{ $field['unit'] }}</span>@endisset</span>
                                @endisset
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
                    <div><dt>System Name</dt><dd>{{ $settings['system_name'] }}</dd></div>
                    <div><dt>Version</dt><dd>v1.0.0</dd></div>
                    <div><dt>Build Date</dt><dd>September 17, 2026</dd></div>
                    <div><dt>Database</dt><dd class="lk-green">● Connected</dd></div>
                    <div><dt>Server</dt><dd class="lk-green">● Online</dd></div>
                </dl>
            </section>
        </div>
    @elseif ($tab === 'backup')
        <div class="lk-grid lk-grid-three lk-dense">
            <form class="lk-card" method="POST" action="{{ route('backups.store') }}">
                @csrf
                <h2 class="lk-heading">Create Backup</h2>
                <p class="lk-subtitle">Save a copy of the system database. Uploaded documents and receipts are not included.</p>
                <button class="lk-btn" type="submit">Create Backup</button>
            </form>
            <form class="lk-card" method="POST" action="{{ route('backups.restore') }}" enctype="multipart/form-data">
                @csrf
                <h2 class="lk-heading">Restore Backup</h2>
                <p class="lk-subtitle">Replace the current data with a backup file. The current data is backed up first, and everyone must log in again.</p>
                <label class="lk-field"><span class="lk-label">Backup File</span><input class="lk-input" name="file" type="file" accept=".sql" required></label>
                <label class="lk-field"><span class="lk-label">Your Password</span><input class="lk-input" name="password" type="password" autocomplete="current-password" required></label>
                <button class="lk-btn" type="submit">Restore</button>
            </form>
        </div>
        <h2 class="lk-heading mt-4">Saved Backups</h2>
        <div class="lk-table-wrap">
            <table class="lk-table lk-table-bold">
                <thead><tr><th scope="col">Date &amp; Time</th><th scope="col">File</th><th scope="col">Size</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    @forelse ($backups as $backup)
                        <tr>
                            <td>{{ Illuminate\Support\Carbon::createFromTimestamp($backup['created_at'], config('app.timezone'))->format('m/d/Y g:i A') }}</td><td>{{ $backup['name'] }}</td><td>{{ Number::fileSize($backup['size']) }}</td>
                            <td>
                                <div class="lk-actions gap-1">
                                    <a class="lk-btn lk-btn-sm" href="{{ route('backups.show', $backup['name']) }}">Download</a>
                                    <button class="lk-btn lk-btn-sm lk-btn-danger" type="button" data-bs-toggle="modal" data-bs-target="#restore-modal" data-action="{{ route('backups.restore', $backup['name']) }}" data-values="{{ json_encode(['file' => $backup['name']]) }}">Restore</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No backup has been created yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @push('modals')
            <x-modal id="restore-modal" title="Restore Backup" :action="route('backups.restore')" form>
                <p>All current data will be replaced with <strong data-value="file"></strong>. The current data is backed up first, and everyone must log in again.</p>
                <label class="lk-field mb-0"><span class="lk-label">Your Password</span><input class="lk-input" name="password" type="password" autocomplete="current-password" required></label>
                <x-slot:footer>
                    <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="lk-btn lk-btn-danger" type="submit">Restore</button>
                </x-slot:footer>
            </x-modal>
        @endpush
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
