<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** KF-023 / KF-024: data invoice hasil pembacaan OCR yang sudah dikoreksi pengguna. */
class VerifikasiInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'id_pengeluaran' => ['required', 'integer', 'exists:pengeluaran,id_pengeluaran'],
            'no_invoice' => ['required', 'string', 'max:60'],
            'tgl_invoice' => ['required', 'date'],
            'total_invoice' => ['required', 'numeric', 'gt:0', 'max:99999999999999'],
            'teks_ocr' => ['nullable', 'string', 'max:20000'],
        ];
    }
}
