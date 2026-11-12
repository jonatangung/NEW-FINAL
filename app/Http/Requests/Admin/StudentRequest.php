<?php

namespace App\Http\Requests\Admin;

use App\Models\Student;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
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
        $id = $this->route('student')?->id;

        return [
            'nis' => ['required', 'string', 'max:20', Rule::unique('students', 'nis')->ignore($id)],
            'name' => ['required', 'string', 'max:100'],
            'class_id' => ['required', 'exists:classes,id'],
            'barcode_value' => ['required', 'string', 'max:50', Rule::unique('students', 'barcode_value')->ignore($id)],
            'status' => ['required', Rule::in([Student::STATUS_AKTIF, Student::STATUS_NONAKTIF])],
            'user_id' => [
                'nullable',
                Rule::unique('students', 'user_id')->ignore($id),
                Rule::exists('users', 'id')->where('role', 'siswa'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.exists' => 'Pengguna terpilih bukan berperan siswa.',
            'user_id.unique' => 'Pengguna tersebut sudah terhubung ke siswa lain.',
        ];
    }
}
