<?php

namespace App\Http\Requests\Maintenance;

use App\Http\Requests\ApiFormRequest;

class UpdateMaintenanceRequestRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
            'lease_id' => ['nullable', 'integer', 'exists:leases,id'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'category' => ['sometimes', 'required', 'string', 'max:100'],
            'description' => ['sometimes', 'required', 'string'],
            'priority' => ['nullable', 'in:low,medium,high,urgent'],
            'status' => ['nullable', 'in:pending,in_progress,completed,cancelled'],
            'preferred_schedule' => ['nullable', 'date'],
            'assigned_to' => ['nullable', 'string', 'max:100'],
            'images' => ['nullable', 'array'],
            'images.*' => ['file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
    }
}
