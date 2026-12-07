<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** KF-014 / KF-015: keputusan Utama atas RAB. */
class KeputusanRabRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'keputusan' => ['required', 'in:setujui,tolak,kembalikan'],
            'catatan' => ['required_if:keputusan,tolak,kembalikan', 'nullable', 'string', 'max:1000'],
        ];
    }
}
