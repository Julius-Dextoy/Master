<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Access Denied | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<main class="lk-denied lk-modal lk-modal-danger">
    <div class="modal-dialog w-100">
        <div class="modal-content bg-white">
            <div class="modal-header"><h1 class="modal-title">Access Denied</h1></div>
            <div class="modal-body">
                <div class="lk-message mb-0">
                    <x-icon name="x" class="lk-icon-x" />
                    <div>
                        <strong>You are not authorized to open this page.</strong>
                        <small>Please contact the owner or Super Admin to request access.</small>
                    </div>
                </div>
            </div>
            @auth
                <div class="modal-footer d-flex justify-content-end">
                    <x-logout-button class="lk-btn" />
                </div>
            @endauth
        </div>
    </div>
</main>
@auth
    <x-confirm-modal />
@endauth
</body>
</html>
