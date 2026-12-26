<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class UserAuthenticator
{
    /**
     * @param  array{username: string, password: string}  $credentials
     *
     * @throws ValidationException
     */
    public function authenticate(array $credentials, bool $forMobile): User
    {
        if (! Auth::guard('web')->validate($credentials)) {
            $this->reject('Invalid username or password.');
        }

        $user = User::with('role')->where('username', $credentials['username'])->firstOrFail();

        if (! $user->isActive()) {
            $this->reject('This account has been deactivated.');
        }

        if ($user->role->isMobile() !== $forMobile) {
            $this->reject($forMobile
                ? 'Please use the web portal to log in.'
                : 'Please use the mobile app to log in.');
        }

        ActivityLog::record($user, 'login', $forMobile ? 'Logged in to the mobile app' : 'Logged in to the web portal');

        return $user;
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['username' => $message]);
    }
}
