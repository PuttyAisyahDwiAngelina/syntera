<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** KF-033: Utama menyetujui atau menolak reimbursement. */
class KeputusanReimbursementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'keputusan' => ['required', 'in:setujui,tolak'],
            'alasan' => ['required_if:keputusan,tolak', 'nullable', 'string', 'max:1000'],
        ];
    }
}
