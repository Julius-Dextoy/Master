<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="layout-fixed sidebar-expand-lg lk-portal">
<div class="app-wrapper">
    <header class="app-header">
        <button class="lk-bell lk-menu-toggle d-lg-none" type="button" data-lte-toggle="sidebar" aria-label="Toggle menu"><x-icon name="menu" /></button>
        <span class="lk-mark" aria-hidden="true">LK</span>
        <a class="lk-wordmark" href="{{ $menu[0]['url'] ?? '#' }}">LIKRONA</a>
        <div class="lk-header-tools">
            <button class="lk-bell" type="button" aria-expanded="false" aria-controls="lk-notifications" aria-label="Notifications">
                <x-icon name="bell" />
                @if ($unreadCount > 0)
                    <span class="lk-bell-count">{{ $unreadCount }}</span>
                @endif
            </button>
            <x-icon name="user" />
            <button class="lk-header-link" type="button" data-bs-toggle="modal" data-bs-target="#profile-modal">Profile</button>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="lk-header-link" type="submit">Logout</button>
            </form>
        </div>
    </header>
    <aside class="app-sidebar">
        <div class="sidebar-wrapper">
            <nav aria-label="Main menu">
                <ul class="lk-menu">
                    @foreach ($menu as $item)
                        @php($isExpanded = request()->routeIs('collectors.*') && $item['children'] !== [])
                        <li>
                            @if ($item['children'])
                                <button @class(['lk-menu-item', 'active' => $item['active'] && ! $isExpanded]) type="button" data-bs-toggle="collapse" data-bs-target="#record-menu" aria-controls="record-menu" aria-expanded="{{ $isExpanded ? 'true' : 'false' }}">
                                    <x-icon :name="$item['icon']" /> {{ $item['label'] }} <x-icon name="chevron" class="lk-menu-arrow" />
                                </button>
                                <div @class(['collapse', 'show' => $isExpanded]) id="record-menu">
                                    <ul class="lk-submenu">
                                        @foreach ($item['children'] as $child)
                                            <li><a @class(['lk-menu-item', 'active' => $child['active']]) href="{{ $child['url'] }}" @if ($child['active']) aria-current="page" @endif>{{ $child['label'] }}</a></li>
                                        @endforeach
                                    </ul>
                                </div>
                            @else
                                <a @class(['lk-menu-item', 'active' => $item['active']]) href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif>
                                    <x-icon :name="$item['icon']" /> {{ $item['label'] }}
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>
        </div>
    </aside>
    <main class="app-main">
        <h1 class="visually-hidden">@yield('title')</h1>
        @if (session('status'))
            <p class="lk-alert lk-no-print" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <ul class="lk-alert lk-alert-error lk-no-print" role="alert">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif
        @yield('content')
        @hasSection('sample')
            <p class="lk-sample-note">Sample data from the SRS prototype. This page is not connected to the database yet.</p>
        @endif
    </main>
</div>
<div id="lk-notifications" hidden>
    <div class="lk-notifications-shade"></div>
    <section class="lk-notifications" aria-label="Notifications">
        <header><strong>Notifications</strong><button class="lk-header-link" type="button" data-mark-read="{{ route('notifications.read') }}">Mark all as read</button></header>
        @forelse ($notifications as $notification)
            @php($label = App\Models\Notification::LABELS[$notification->type] ?? $notification->type)
            <article @class(['lk-notification', 'unread' => $notification->isUnread()])>
                <time>{{ $notification->sent_at->isToday() ? $notification->sent_at->format('g:i A') : $notification->sent_at->format('m/d/Y') }}</time>
                <span class="lk-tag lk-tag-{{ Str::slug($label) }}">{{ $label }}</span>
                <div>{{ $notification->message }}</div>
            </article>
        @empty
            <p class="lk-empty">No notifications yet.</p>
        @endforelse
        <footer>
            <a href="{{ auth()->user()->canAccess(App\Enums\Module::Sms) ? route('sms.reminders', 'overdue') : '#' }}">View All Notifications</a>
        </footer>
    </section>
</div>
<x-modal id="profile-modal" title="Profile">
    <dl class="lk-pairs">
        <div><dt>Username</dt><dd>{{ auth()->user()->username }}</dd></div>
        <div><dt>Role</dt><dd>{{ auth()->user()->role->name }}</dd></div>
        <div><dt>Status</dt><dd class="lk-green">{{ auth()->user()->status }}</dd></div>
    </dl>
    <x-slot:footer><button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Close</button></x-slot:footer>
</x-modal>
<x-modal id="confirm-modal" title="Confirm" form>
    <p class="mb-0" data-value="message"></p>
    <x-slot:footer>
        <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Cancel</button>
        <button class="lk-btn" type="submit"><span data-value="action">Confirm</span></button>
    </x-slot:footer>
</x-modal>
@stack('modals')
<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div class="toast text-bg-dark" id="lk-toast" role="status"><div class="toast-body"></div></div>
</div>
</body>
</html>
