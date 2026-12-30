<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProfileController extends Controller
{
    /**
     * @return array<string, mixed>
     */
    public function show(Request $request): array
    {
        $person = $request->user()->collector ?? $request->user()->borrower;

        return [
            'userId' => $request->user()->id,
            ...$person->only(['firstname', 'middlename', 'lastname', 'contact_no', 'email']),
            'birthdate' => $person->birthdate->toDateString(),
            'address' => ($person->purok ? "Purok {$person->purok}, " : '').$person->address(),
        ];
    }

    /**
     * Only the contact details can be changed in the app. Names and address are kept by Admin/Staff.
     */
    public function update(Request $request): Response
    {
        $data = $request->validate([
            'contact_no' => ['required', 'regex:/^(09|\+639)\d{9}$/'],
            'email' => ['nullable', 'email', 'max:250'],
        ], ['contact_no.regex' => 'Enter a mobile number such as 09123456789.']);
        ($request->user()->collector ?? $request->user()->borrower)->update($data);
        ActivityLog::record($request->user(), 'profile updated', 'Updated own contact details');

        return response()->noContent();
    }

    /**
     * Changing the password logs out every other device.
     */
    public function password(Request $request): Response
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password:sanctum'],
            'password' => ['required', 'string', 'min:'.Setting::read('min_password_length'), 'max:250', 'confirmed', 'different:current_password'],
        ], ['current_password.current_password' => 'The current password is incorrect.']);
        $user = $request->user();
        $user->update(['password' => $data['password']]);
        $user->tokens()->whereKeyNot($user->currentAccessToken()->id)->delete();
        ActivityLog::record($user, 'password changed', 'Changed own password in the mobile app');

        return response()->noContent();
    }
}
