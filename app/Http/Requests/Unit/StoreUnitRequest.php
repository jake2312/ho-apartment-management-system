<?php

namespace App\Http\Requests\Unit;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class StoreUnitRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'building' => ['required', 'string', 'max:100'],
            'floor' => ['nullable', 'string', 'max:50'],
            'unit_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('units', 'unit_number')->where(fn ($query) => $query->where('building', $this->input('building'))),
            ],
            'monthly_rent' => ['required', 'numeric', 'min:0'],
            'status' => ['nullable', 'in:vacant,occupied'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
