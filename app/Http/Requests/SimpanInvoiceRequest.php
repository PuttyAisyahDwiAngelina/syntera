<?php

namespace App\Http\Requests;

/** Menyimpan invoice setelah konfirmasi pengguna (AK-04). */
class SimpanInvoiceRequest extends VerifikasiInvoiceRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'dikonfirmasi_pengguna' => ['required', 'accepted'],
            // Berkas invoice wajib diunggah dulu; isian manual tanpa berkas tidak diterima.
            'berkas' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
    }
}
