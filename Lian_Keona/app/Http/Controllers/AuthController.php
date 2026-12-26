<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\UserAuthenticator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, UserAuthenticator $authenticator): RedirectResponse
    {
        $user = $authenticator->authenticate($request->validated(), forMobile: false);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put(User::PERMISSIONS_SESSION_KEY, $user->role->views);

        return redirect()->route('dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        ActivityLog::record($request->user(), 'logout', 'Logged out of the web portal');

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
