<?php

namespace App\Http\Requests\Unit;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class UpdateUnitRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $unitId = $this->route('unit')?->id ?? $this->route('unit');

        return [
            'building' => ['sometimes', 'required', 'string', 'max:100'],
            'floor' => ['nullable', 'string', 'max:50'],
            'unit_number' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('units', 'unit_number')
                    ->where(fn ($query) => $query->where('building', $this->input('building', $this->route('unit')?->building)))
                    ->ignore($unitId),
            ],
            'monthly_rent' => ['sometimes', 'required', 'numeric', 'min:0'],
            'status' => ['nullable', 'in:vacant,occupied'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
