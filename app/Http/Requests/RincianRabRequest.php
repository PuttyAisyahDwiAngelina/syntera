<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** KF-010: validasi rincian RAB (dipakai untuk ubah draf dan revisi). */
class RincianRabRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Otorisasi per tindakan ditegakkan Policy di RabService.
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'rincian' => ['required', 'array', 'min:1', 'max:100'],
            'rincian.*.id_kategori' => ['required', 'integer', 'exists:kategori_anggaran,id_kategori'],
            'rincian.*.uraian' => ['required', 'string', 'max:200'],
            'rincian.*.kuantitas' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'rincian.*.satuan' => ['required', 'string', 'max:30'],
            'rincian.*.harga_satuan' => ['required', 'numeric', 'min:0', 'max:99999999999999'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'rincian' => 'rincian RAB',
            'rincian.*.id_kategori' => 'kategori anggaran',
            'rincian.*.uraian' => 'uraian',
            'rincian.*.kuantitas' => 'kuantitas',
            'rincian.*.satuan' => 'satuan',
            'rincian.*.harga_satuan' => 'harga satuan',
        ];
    }
}
