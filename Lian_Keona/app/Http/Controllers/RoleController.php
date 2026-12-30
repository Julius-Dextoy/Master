<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Http\Requests\SaveRoleRequest;
use App\Models\ActivityLog;
use App\Models\Role;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RoleController extends Controller
{
    private const AREAS = ['Web Portal', 'Mobile App'];

    public function index(ListRequest $request): View
    {
        $area = $request->validated('area');

        return view('roles.index', [
            'roles' => Role::orderBy('id')->get()
                ->when(in_array($area, self::AREAS, true), fn ($roles) => $roles->filter(fn (Role $role): bool => $role->isMobile() === ($area === 'Mobile App'))),
            'areas' => self::AREAS,
        ]);
    }

    public function store(SaveRoleRequest $request): RedirectResponse
    {
        $role = Role::create($request->validated());
        ActivityLog::record($request->user(), 'role added', "Added role {$role->name}: ".implode(', ', $role->views));

        return back()->with('status', "Role {$role->name} was created.");
    }

    /**
     * The new permissions apply the next time the users of the role log in (FR-074).
     */
    public function update(SaveRoleRequest $request, Role $role): RedirectResponse
    {
        $role->update($request->validated());
        ActivityLog::record($request->user(), 'role updated', "Updated role {$role->name}: ".implode(', ', $role->views));

        return back()->with('status', "Role {$role->name} was updated. The changes apply the next time its users log in.");
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        if ($role->users()->exists()) {
            throw ValidationException::withMessages(['role' => "Role {$role->name} still has accounts. Give them another role first."]);
        }

        $role->delete();
        ActivityLog::record($request->user(), 'role removed', "Removed role {$role->name}");

        return back()->with('status', "Role {$role->name} was removed.");
    }
}
