<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Services\UserAuthenticator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function store(LoginRequest $request, UserAuthenticator $authenticator): JsonResponse
    {
        $user = $authenticator->authenticate($request->validated(), forMobile: true);

        if (! Setting::isOn('allow_multiple_login')) {
            $user->tokens()->delete();
        }

        $token = $user->createToken('mobile', $user->role->views, now()->addDays(30));

        return response()->json([
            'token' => $token->plainTextToken,
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'role' => $user->role->name,
                'type' => $user->role->mobileType(),
                'permissions' => $user->role->views,
            ],
        ]);
    }

    public function destroy(Request $request): Response
    {
        ActivityLog::record($request->user(), 'logout', 'Logged out of the mobile app');
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
