<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PersonRequest extends FormRequest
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
            'firstname' => ['required', 'string', 'max:250'],
            'middlename' => ['nullable', 'string', 'max:250'],
            'lastname' => ['required', 'string', 'max:250'],
            'gender' => ['required', Rule::in(['Male', 'Female'])],
            'birthdate' => ['required', 'date_format:Y-m-d', 'before:today'],
            'contact_no' => ['required', 'regex:/^(09|\+639)\d{9}$/'],
            'municipality' => ['required', 'string', 'max:250'],
            'barangay' => ['required', 'string', 'max:250'],
            'purok' => ['required', 'string', 'max:250'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['contact_no.regex' => 'Enter a mobile number such as 09123456789.'];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('contact_no'))) {
            $this->merge(['contact_no' => preg_replace('/[\s-]+/', '', $this->input('contact_no'))]);
        }
    }
}
