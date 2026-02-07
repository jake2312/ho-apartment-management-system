<?php

namespace App\Http\Requests\Tenant;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class UpdateTenantRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = $this->route('tenant')?->id ?? $this->route('tenant');

        return [
            'user_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                Rule::unique('tenants', 'user_id')->ignore($tenantId),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('tenants', 'email')->ignore($tenantId)],
            'address' => ['nullable', 'string', 'max:255'],
            'emergency_contact' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:active,moved_out'],
            'notes' => ['nullable', 'string'],
            'id_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'contract_document' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }
}
