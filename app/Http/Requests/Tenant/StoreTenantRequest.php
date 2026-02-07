<?php

namespace App\Http\Requests\Tenant;

use App\Http\Requests\ApiFormRequest;

class StoreTenantRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'integer', 'exists:users,id', 'unique:tenants,user_id'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255', 'unique:tenants,email'],
            'address' => ['nullable', 'string', 'max:255'],
            'emergency_contact' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:active,moved_out'],
            'notes' => ['nullable', 'string'],
            'id_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'contract_document' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }
}
