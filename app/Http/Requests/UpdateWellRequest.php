<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWellRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $wellId = $this->route('well');

        return [
            'company_id' => 'sometimes|required|exists:companies,id',
            'name'       => 'sometimes|required|string|max:100',
            'well_code'  => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('wells', 'well_code')->ignore($wellId),
            ],
            'status'     => 'sometimes|required|in:active,inactive',
            'section'    => 'sometimes|required|string|max:50',
        ];
    }
}
