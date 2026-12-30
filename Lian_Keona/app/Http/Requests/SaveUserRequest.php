<?php

namespace App\Http\Requests;

use App\Models\Borrower;
use App\Models\Collector;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Validator;

class SaveUserRequest extends FormRequest
{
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
            'username' => ['required', 'string', 'regex:/^[A-Za-z0-9._-]+$/', 'max:250', Rule::unique(User::class)->ignore($this->route('user'))],
            'password' => [Rule::requiredIf($this->route('user') === null), 'nullable', 'string', 'min:'.Setting::read('min_password_length'), 'max:250'],
            'role_id' => ['required', 'integer', Rule::exists(Role::class, 'id')],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
            'collector_id' => ['nullable', 'integer', $this->withoutAccount(Collector::class)],
            'borrower_id' => ['nullable', 'integer', $this->withoutAccount(Borrower::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['username.regex' => 'The username may only contain letters, numbers, dots, dashes, and underscores.'];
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

            $type = Role::findOrFail($this->integer('role_id'))->mobileType();
            $user = $this->route('user');

            if ($user instanceof User) {
                if ($type !== $user->role->mobileType()) {
                    $validator->errors()->add('role_id', 'A mobile account cannot be changed to another kind of account. Create a new account instead.');
                }

                if ($user->is($this->user()) && ($this->input('status') !== 'Active' || $this->integer('role_id') !== $user->role_id)) {
                    $validator->errors()->add('status', 'You cannot deactivate your own account or change its role.');
                }

                return;
            }

            foreach (['collector', 'borrower'] as $record) {
                if ($this->filled("{$record}_id") !== ($record === $type)) {
                    $validator->errors()->add("{$record}_id", $record === $type
                        ? "Choose the {$record} record that will use this account."
                        : "Leave the {$record} record empty for this role.");
                }
            }
        }];
    }

    /**
     * @param  class-string<Borrower|Collector>  $model
     */
    private function withoutAccount(string $model): Exists
    {
        return Rule::exists($model, 'id')->whereNull('archived_at')->whereNull('user_id');
    }
}
