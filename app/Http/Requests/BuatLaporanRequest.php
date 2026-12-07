<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** KF-035 / KF-036: permintaan penyusunan laporan (diproses Queue Job). */
class BuatLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'jenis' => ['required', 'in:laba_rugi,realisasi_anggaran,pengeluaran'],
            'dari' => ['required_unless:jenis,realisasi_anggaran', 'nullable', 'date'],
            'sampai' => ['required_unless:jenis,realisasi_anggaran', 'nullable', 'date', 'after_or_equal:dari'],
            'id_kegiatan' => ['nullable', 'integer', 'exists:kegiatan,id_kegiatan'],
        ];
    }
}
