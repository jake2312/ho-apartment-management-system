<?php

namespace App\Http\Requests\Invoice;

use App\Http\Requests\ApiFormRequest;

class GenerateMonthlyInvoicesRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
            'lease_ids' => ['nullable', 'array'],
            'lease_ids.*' => ['integer', 'exists:leases,id'],
        ];
    }
}
