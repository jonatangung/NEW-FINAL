<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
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
        return [
            'jam_masuk' => ['required', 'date_format:H:i'],
            'batas_terlambat' => ['required', 'date_format:H:i'],
            'batas_scan' => ['required', 'date_format:H:i'],
            'alpha_cutoff_time' => ['required', 'date_format:H:i'],
            'hari_sekolah' => ['required', 'regex:/^[0-6](-[0-6])?$/'],
            'face_threshold' => ['required', 'numeric', 'between:0,2'],
            'max_percobaan_wajah' => ['required', 'integer', 'between:1,10'],
        ];
    }

    public function messages(): array
    {
        return [
            'hari_sekolah.regex' => 'Format hari sekolah contoh: 1-5 (0=Minggu, 1=Senin, ..., 6=Sabtu).',
        ];
    }
}
