<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveCertificateTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true
            && $this->user()?->is_active === true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('editable_fields')) {
            $this->merge([
                'editable_fields' => [],
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'template_name' => ['required', 'string', 'max:150'],
            'barangay_name' => ['required', 'string', 'max:150'],
            'municipality' => ['nullable', 'string', 'max:150'],
            'province' => ['nullable', 'string', 'max:150'],

            'paper_size' => ['required', 'in:A4,letter,legal'],
            'orientation' => ['required', 'in:portrait,landscape'],

            'title' => ['required', 'string', 'max:255'],
            'body_template' => ['required', 'string', 'max:100000'],

            'editable_fields' => [
                'nullable',
                'array',
                'list',
                'max:30',
            ],

            'editable_fields.*' => [
                'required',
                'string',
                'max:64',
                'distinct',
                'regex:/^[a-z][a-z0-9_]*$/D',
            ],

            'signatory_name' => ['nullable', 'string', 'max:150'],
            'signatory_position' => ['nullable', 'string', 'max:150'],
            'second_signatory_name' => ['nullable', 'string', 'max:150'],
            'second_signatory_position' => ['nullable', 'string', 'max:150'],

            'base_version' => ['required', 'integer', 'min:0'],

            'revision_token' => ['nullable', 'uuid'],

            'template_code' => ['missing'],
            'certificate_type_id' => ['missing'],
            'version' => ['missing'],
            'is_active' => ['missing'],
            'published_by' => ['missing'],
            'published_at' => ['missing'],
            'created_by' => ['missing'],
            'updated_by' => ['missing'],
            'logo_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'max:2048',
                'dimensions:min_width=32,min_height=32,max_width=2000,max_height=2000',
            ],

            'seal_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'max:2048',
                'dimensions:min_width=32,min_height=32,max_width=2000,max_height=2000',
            ],

            'remove_logo' => ['sometimes', 'boolean'],
            'remove_seal' => ['sometimes', 'boolean'],

            'logo_path' => ['missing'],
            'seal_path' => ['missing'],
        ];
    }

    public function messages(): array
    {
        return [
            'template_name.required' =>
                'Please enter a template name.',

            'barangay_name.required' =>
                'Please enter the barangay name.',

            'title.required' =>
                'Please enter the certificate title.',

            'body_template.required' =>
                'Please enter the certificate content.',

            'body_template.max' =>
                'The certificate content is too long.',

            'paper_size.in' =>
                'Please select a supported paper size.',

            'orientation.in' =>
                'Please select portrait or landscape orientation.',

            'editable_fields.list' =>
                'Custom fields must be provided as a list.',

            'editable_fields.max' =>
                'A template may contain up to 30 editable fields.',

            'editable_fields.*.distinct' =>
                'Custom field names must be unique.',

            'editable_fields.*.regex' =>
                'Field names must begin with a lowercase letter and contain only lowercase letters, numbers, and underscores.',

            'base_version.required' =>
                'The template version is required. Reload the editor and try again.',

            'revision_token.uuid' =>
                'The draft revision is invalid. Reload the editor and try again.',
        ];
    }
}
