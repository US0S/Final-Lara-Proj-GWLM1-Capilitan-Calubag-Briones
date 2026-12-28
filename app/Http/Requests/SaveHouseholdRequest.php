<?php

namespace App\Http\Requests;

use App\Models\Household;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveHouseholdRequest extends FormRequest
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
        $household = $this->route('household');

        $householdId = $household instanceof Household
            ? $household->id
            : null;

        return [
            'purok_id' => [
                'required',
                'integer',
                'exists:puroks,id',
            ],

            'household_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('households', 'household_code')
                    ->ignore($householdId),
            ],

            'house_number' => [
                'required',
                'string',
                'max:30',
            ],

            'street' => [
                'nullable',
                'string',
                'max:255',
            ],

            'head_resident_id' => [
                'nullable',
                'integer',
                Rule::exists('residents', 'id')->where(
                    fn ($query) => $query->where(
                        'household_id',
                        $householdId ?? 0
                    )
                ),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'purok_id.required' => 'Please select a Purok.',
            'purok_id.exists' => 'The selected Purok does not exist.',

            'household_code.required' => 'Household code is required.',
            'household_code.unique' => 'This household code is already registered.',

            'house_number.required' => 'House number is required.',

            'head_resident_id.exists' =>
                'The selected household head must be a resident of this household.',
        ];
    }
}
