<?php

namespace App\Http\Controllers;

use App\Enums\Module;
use App\Http\Requests\ListRequest;
use App\Http\Requests\SaveUserRequest;
use App\Models\ActivityLog;
use App\Models\Borrower;
use App\Models\Collector;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    private const PER_PAGE = 25;

    public function index(ListRequest $request): View
    {
        return view('users.index', [
            'users' => User::with('role', 'collector', 'borrower')
                ->when($request->validated('role'), fn (Builder $query, string $role) => $query->whereRelation('role', 'name', $role))
                ->orderBy('id')->paginate(self::PER_PAGE)->withQueryString(),
            'roleOptions' => Role::orderBy('id')->pluck('name', 'id')->all(),
            'collectorOptions' => Collector::listed()->whereNull('user_id')->options(),
            'borrowerOptions' => Borrower::listed()->whereNull('user_id')->options(),
        ]);
    }

    public function store(SaveUserRequest $request, NotificationService $notifications): RedirectResponse
    {
        $user = DB::transaction(function () use ($request, $notifications): User {
            $user = User::create($request->safe()->only(['username', 'password', 'role_id', 'status']));

            foreach (['collector_id' => Collector::class, 'borrower_id' => Borrower::class] as $field => $model) {
                if ($request->filled($field)) {
                    $model::findOrFail($request->integer($field))->user()->associate($user)->save();
                }
            }

            ActivityLog::record($request->user(), 'user added', "Added user {$user->username}");

            if (Setting::isOn('notify_new_user')) {
                $notifications->sendToStaff(Module::Users, null, 'user', "The account {$user->username} ({$user->role->name}) was created.");
            }

            return $user;
        });

        return back()->with('status', "Account {$user->username} was created.");
    }

    public function update(SaveUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->safe()->only(['username', 'role_id', 'status']);

        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $user->update($data);

        if ($request->filled('password') || ! $user->isActive()) {
            $user->tokens()->delete();
        }

        ActivityLog::record($request->user(), 'user updated', "Updated user {$user->username}");

        return back()->with('status', "Account {$user->username} was updated.");
    }

    /**
     * Accounts are deactivated instead of deleted because their records are kept (FR-071).
     */
    public function deactivate(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => 'You cannot deactivate your own account.']);
        }

        $user->update(['status' => 'Inactive']);
        $user->tokens()->delete();
        ActivityLog::record($request->user(), 'user deactivated', "Deactivated user {$user->username}");

        return back()->with('status', "Account {$user->username} was deactivated.");
    }
}
