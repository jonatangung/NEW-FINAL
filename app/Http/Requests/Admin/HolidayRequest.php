<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HolidayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('admin');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $id = $this->route('holiday')?->id;

        return [
            'date' => ['required', 'date', Rule::unique('holidays', 'date')->ignore($id)],
            'description' => ['required', 'string', 'max:150'],
        ];
    }
}
