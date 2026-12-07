<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** KF-034: pencatatan pencairan dana (transfer dilakukan manual di luar sistem, BT-03). */
class CairkanReimbursementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'no_bukti_pencairan' => ['required', 'string', 'max:60'],
        ];
    }
}
