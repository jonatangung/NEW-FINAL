<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TeacherRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $jabatanIds = $this->input('jabatan_ids', []);

        if ($this->has('jabatan_id')) {
            $jabatanIds = [$this->input('jabatan_id')];
        }

        $this->merge([
            'jabatan_ids' => array_values(array_filter($jabatanIds)),
        ]);
    }

    public function authorize(): bool
    {
        return $this->user()->hasRole('admin');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $id = $this->route('teacher')?->id;

        return [
            'user_id' => [
                'required',
                Rule::unique('teachers', 'user_id')->ignore($id),
                Rule::exists('users', 'id')->where('role', 'guru'),
            ],
            'nip' => ['required', 'string', 'max:30', Rule::unique('teachers', 'nip')->ignore($id)],
            'jabatan_ids' => ['array'],
            'jabatan_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('jabatan_guru', 'id')->where('aktif', true),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.exists' => 'Pengguna terpilih bukan berperan guru.',
            'user_id.unique' => 'Pengguna tersebut sudah memiliki data guru.',
        ];
    }
}
