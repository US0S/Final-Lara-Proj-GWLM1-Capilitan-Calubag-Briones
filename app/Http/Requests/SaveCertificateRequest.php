<?php

namespace App\Http\Requests;

use App\Models\CertificateRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCertificateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('put') || $this->isMethod('patch');

        $existingRequest = $isUpdate
            ? $this->route('certificate_request')
            : null;

        $existingTypeId = $existingRequest instanceof CertificateRequest
            ? $existingRequest->certificate_type_id
            : null;

        $certificateTypeRule = Rule::exists('certificate_types', 'id')
            ->where(function ($query) use ($existingTypeId) {
                $query->where(function ($query) use ($existingTypeId) {
                    $query->where(function ($available) {
                        $available->where('is_active', true)
                            ->whereExists(function ($template) {
                                $template->selectRaw('1')
                                    ->from('certificate_template_settings')
                                    ->whereColumn(
                                        'certificate_template_settings.certificate_type_id',
                                        'certificate_types.id'
                                    )
                                    ->where('certificate_template_settings.is_active', true);
                            });
                    });

                    if ($existingTypeId !== null) {
                        $query->orWhere('id', $existingTypeId);
                    }
                });
            });

        return [
            'resident_id' => [
                'required',
                'integer',
                'exists:residents,id',
            ],

            'certificate_type_id' => [
                'required',
                'integer',
                $certificateTypeRule,
            ],

            'required_fee' => [
                'missing',
            ],

            'purpose' => [
                'required',
                'string',
                'max:2000',
            ],

            'status' => [
                $isUpdate ? 'required' : 'sometimes',
                $isUpdate
                    ? Rule::in([
                        'pending',
                        'approved',
                        'rejected',
                        'released',
                    ])
                    : Rule::in(['pending']),
            ],

            'remarks' => [
                'nullable',
                'string',
                'max:2000',
                'required_if:status,rejected',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'resident_id.required' =>
                'Please select a resident.',

            'resident_id.exists' =>
                'The selected resident does not exist.',

            'certificate_type_id.required' =>
                'Please select a certificate type.',

            'certificate_type_id.exists' =>
                'The selected certificate type is inactive or has no active published template.',

            'required_fee.missing' =>
                'The required fee is determined automatically and cannot be submitted manually.',

            'purpose.required' =>
                'Please provide the purpose of the request.',

            'status.required' =>
                'Please select a request status.',

            'status.in' =>
                'The selected request status is invalid.',

            'remarks.required_if' =>
                'Please provide a reason when rejecting a request.',
        ];
    }
}
