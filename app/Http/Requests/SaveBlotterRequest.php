<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBlotterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->is_active
            && in_array($user->role, ['admin', 'staff'], true);
    }

    public function rules(): array
    {
        return [
            'complainant_id' => [
                'required',
                'integer',
                'exists:residents,id',
            ],

            'respondent_id' => [
                'required',
                'integer',
                'exists:residents,id',
                'different:complainant_id',
            ],

            'incident_date' => [
                'required',
                'date',
                'before_or_equal:today',
            ],

            'incident_time' => [
                'nullable',
                'date_format:H:i',
            ],

            'location' => [
                'required',
                'string',
                'max:255',
            ],

            'incident_description' => [
                'required',
                'string',
                'max:10000',
            ],

            'action_taken' => [
                'nullable',
                'required_if:status,ongoing,settled,referred',
                'string',
                'max:10000',
            ],

            'status' => [
                'required',
                Rule::in([
                    'open',
                    'ongoing',
                    'settled',
                    'referred',
                ]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'complainant_id.required' =>
                'Please select a complainant.',

            'complainant_id.exists' =>
                'The selected complainant does not exist.',

            'respondent_id.required' =>
                'Please select a respondent.',

            'respondent_id.exists' =>
                'The selected respondent does not exist.',

            'respondent_id.different' =>
                'The complainant and respondent must be different residents.',

            'incident_date.required' =>
                'Please provide the incident date.',

            'incident_date.date' =>
                'Please provide a valid incident date.',

            'incident_date.before_or_equal' =>
                'The incident date cannot be in the future.',

            'incident_time.date_format' =>
                'Please provide a valid incident time.',

            'location.required' =>
                'Please provide the incident location.',

            'location.max' =>
                'The location must not exceed 255 characters.',

            'incident_description.required' =>
                'Please describe the incident.',

            'incident_description.max' =>
                'The incident description must not exceed 10,000 characters.',

            'action_taken.required_if' =>
                'Please describe the action taken before updating the case to this status.',

            'action_taken.max' =>
                'The action taken must not exceed 10,000 characters.',

            'status.required' =>
                'Please select a case status.',

            'status.in' =>
                'The selected case status is invalid.',
        ];
    }
}
