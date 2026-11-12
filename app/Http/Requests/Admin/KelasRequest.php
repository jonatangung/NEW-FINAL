<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KelasRequest extends FormRequest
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
        $id = $this->route('class')?->id;

        return [
            'name' => ['required', 'string', 'max:30', Rule::unique('classes', 'name')->ignore($id)],
            'grade' => ['required', 'string', 'max:10'],
            'academic_year' => ['required', 'string', 'max:15'],
            'homeroom_teacher_id' => ['nullable', 'exists:teachers,id'],
        ];
    }
}
