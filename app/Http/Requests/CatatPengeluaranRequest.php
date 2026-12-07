<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** KF-020: mencatat pengeluaran terhadap pos RAB disetujui. */
class CatatPengeluaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'id_kegiatan' => ['required', 'integer', 'exists:kegiatan,id_kegiatan'],
            'id_vendor' => ['required', 'integer', 'exists:vendor,id_vendor'],
            'tgl_bayar' => ['required', 'date', 'before_or_equal:today'],
            'total_pengeluaran' => ['required', 'numeric', 'gt:0', 'max:99999999999999'],
            'deskripsi' => ['required', 'string', 'max:255'],
            'alokasi' => ['required', 'array', 'min:1', 'max:50'],
            'alokasi.*.no_rincian' => ['required', 'integer', 'min:1'],
            'alokasi.*.jumlah' => ['required', 'numeric', 'gt:0', 'max:99999999999999'],
        ];
    }
}
