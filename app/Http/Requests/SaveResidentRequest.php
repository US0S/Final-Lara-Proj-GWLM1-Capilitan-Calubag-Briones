<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveResidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'household_id' => ['required', 'integer', 'exists:households,id'],
            'first_name' => ['required', 'string', 'max:100', "regex:/^[\p{L}\p{M} .'-]+$/u"],
            'middle_name' => ['nullable', 'string', 'max:100', "regex:/^[\p{L}\p{M} .'-]+$/u"],
            'last_name' => ['required', 'string', 'max:100', "regex:/^[\p{L}\p{M} .'-]+$/u"],
            'suffix' => ['nullable', 'string', 'max:20'],
            'sex' => ['required', Rule::in(['female', 'male', 'other'])],
            'birth_date' => ['required', 'date', 'before_or_equal:today'],
            'birthplace' => ['nullable', 'string', 'max:150'],
            'civil_status' => ['required', Rule::in(['single', 'married', 'widowed', 'divorced', 'separated'])],
            'citizenship' => ['required', 'string', 'max:80'],
            'religion' => ['nullable', 'string', 'max:80'],
            'educational_attainment' => ['nullable', 'string', 'max:80'],
            'is_registered_voter' => ['required', 'boolean'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'sector' => ['nullable', 'string', 'max:100'],
            'residency_status' => ['required', Rule::in(['active', 'transferred', 'deceased'])],
            'profile_status' => ['required', Rule::in(['active', 'incomplete', 'under_review'])],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
