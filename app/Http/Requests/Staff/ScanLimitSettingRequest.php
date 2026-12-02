<?php

namespace App\Http\Requests\Staff;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ScanLimitSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin', 'petugas') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'batas_scan' => ['required', 'date_format:H:i'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'batas_scan.required' => 'Batas scan wajib diisi.',
            'batas_scan.date_format' => 'Batas scan harus menggunakan format jam yang valid.',
        ];
    }

    /**
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('batas_scan')) {
                    return;
                }

                $batasTerlambat = substr((string) Setting::get('batas_terlambat', '07:15'), 0, 5);
                if ($this->input('batas_scan') < $batasTerlambat) {
                    $validator->errors()->add(
                        'batas_scan',
                        'Batas scan harus sama dengan atau setelah batas terlambat.'
                    );
                }
            },
        ];
    }
}
