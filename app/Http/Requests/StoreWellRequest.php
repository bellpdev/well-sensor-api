<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWellRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'company_id' => 'required|exists:companies,id',
            'name'       => 'required|string|max:100',
            'well_code'  => 'required|string|max:50|unique:wells,well_code',
            'status'     => 'sometimes|in:active,inactive',
            'section'    => 'sometimes|string|max:50',
        ];
    }
}
