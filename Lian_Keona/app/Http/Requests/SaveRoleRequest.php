<?php

namespace App\Http\Requests;

use App\Enums\Module;
use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveRoleRequest extends FormRequest
{
    /** Modules that the mobile apps can open. */
    private const MOBILE_MODULES = [Module::Home, Module::Borrowers, Module::Loans, Module::Transactions, Module::Concerns];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:250', Rule::unique(Role::class)->ignore($this->route('role'))],
            'description' => ['nullable', 'string', 'max:250'],
            'views' => ['required', 'array', 'list'],
            'views.*' => ['distinct', Rule::enum(Module::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['views.required' => 'Choose at least one feature for this role.'];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $views = $this->array('views');
            $newRole = new Role(['views' => $views]);

            if ($newRole->isMobile() && array_diff($views, array_column(self::MOBILE_MODULES, 'value')) !== []) {
                $validator->errors()->add('views', 'Home is only for mobile app roles. It can be combined with Borrowers, Loans, Transactions, and Concerns only.');
            }

            if (in_array(Module::Restore->value, $views, true) && ! in_array(Module::Archive->value, $views, true)) {
                $validator->errors()->add('views', 'Restore also needs the Archive feature.');
            }

            $role = $this->route('role');

            if (! $role instanceof Role) {
                return;
            }

            if ($newRole->mobileType() !== $role->mobileType() && $role->users()->exists()) {
                $validator->errors()->add('views', 'This role already has accounts, so it cannot be changed between the web portal, the Collector app, and the Borrower app.');
            }

            if ($this->user()->role_id === $role->id && ! in_array(Module::Roles->value, $views, true)) {
                $validator->errors()->add('views', 'You cannot remove the Roles feature from your own role.');
            }
        }];
    }
}
