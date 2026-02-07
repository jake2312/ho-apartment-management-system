<?php

namespace App\Http\Requests\Lease;

use App\Http\Requests\ApiFormRequest;

class UpdateLeaseRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tenant_id' => ['sometimes', 'required', 'integer', 'exists:tenants,id'],
            'unit_id' => ['sometimes', 'required', 'integer', 'exists:units,id'],
            'rent_amount' => ['sometimes', 'required', 'numeric', 'min:0'],
            'due_day' => ['sometimes', 'required', 'integer', 'between:1,28'],
            'contract_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'move_in_date' => ['sometimes', 'required', 'date'],
            'start_date' => ['sometimes', 'required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'deposit' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'in:active,ended'],
            'alert_days_before' => ['nullable', 'integer', 'between:0,30'],
            'alert_on_due' => ['nullable', 'boolean'],
            'alert_days_overdue' => ['nullable', 'integer', 'between:0,30'],
            'notes' => ['nullable', 'string'],
            'ended_at' => ['nullable', 'date'],
        ];
    }
}
