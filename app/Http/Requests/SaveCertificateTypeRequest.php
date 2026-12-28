<?php

namespace App\Http\Requests;

use App\Models\CertificateType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCertificateTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $certificateType = $this->route('certificate_type');

        $certificateTypeId = $certificateType instanceof CertificateType ? $certificateType->id : null;

        return [
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('certificate_types', 'code')
                    ->ignore($certificateTypeId),
            ],
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'fee' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],
            'is_active' => [
                'required',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Certificate code is required.',
            'code.unique' => 'This certificate code already exists.',
            'name.required' => 'Certificate name is required.',
            'fee.required' => 'Certificate fee is required.',
            'fee.numeric' => 'Certificate fee must be a valid amount.',
            'fee.min' => 'Certificate fee cannot be negative.',
        ];
    }
}
