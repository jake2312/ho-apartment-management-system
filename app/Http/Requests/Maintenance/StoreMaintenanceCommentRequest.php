<?php

namespace App\Http\Requests\Maintenance;

use App\Http\Requests\ApiFormRequest;

class StoreMaintenanceCommentRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'comment' => ['required', 'string'],
            'activity_type' => ['nullable', 'in:comment,status_update,assignment'],
            'old_status' => ['nullable', 'string', 'max:50'],
            'new_status' => ['nullable', 'string', 'max:50'],
        ];
    }
}
