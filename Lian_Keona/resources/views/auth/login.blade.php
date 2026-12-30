<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<main class="lk-login">
    <svg class="lk-login-wave" viewBox="0 0 1097 314" preserveAspectRatio="none" aria-hidden="true"><path fill="currentColor" d="M0 43C180 100 370 100 548 43S917-14 1097 43V314H0z"/></svg>
    <form class="lk-login-card" method="POST" action="{{ route('login') }}">
        @csrf
        <h1 class="visually-hidden">Login</h1>
        <img class="lk-login-logo" src="{{ asset('images/lian-keona-logo.png') }}" alt="Lian Keona Lending and Finance">
        @if (session('status'))
            <p class="lk-alert" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div class="lk-login-error" role="alert">{{ $errors->first() }}</div>
        @endif
        <label for="username">Username</label>
        <div class="lk-login-input">
            <x-icon name="person-circle" />
            <input id="username" name="username" value="{{ old('username') }}" autocomplete="username" required autofocus>
        </div>
        <label for="password">Password</label>
        <div class="lk-login-input">
            <x-icon name="lock" />
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <x-password-toggle />
        </div>
        <button class="lk-login-button" type="submit">Login</button>
        <details>
            <summary>Forgot Password ?</summary>
            <p class="mt-2 mb-0">Please contact the owner or Super Admin to reset your password.</p>
        </details>
    </form>
</main>
</body>
</html>
