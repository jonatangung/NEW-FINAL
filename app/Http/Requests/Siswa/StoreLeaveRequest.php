<?php

namespace App\Http\Requests\Siswa;

use App\Models\LeaveRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', LeaveRequest::class)
            && $this->user()->student !== null;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(LeaveRequest::TYPE)],
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'jenis',
            'date_from' => 'tanggal mulai',
            'date_to' => 'tanggal selesai',
            'reason' => 'alasan',
        ];
    }
}
