<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** KF-030: pengajuan reimbursement beserta rincian dan bukti pengeluaran. */
class AjukanReimbursementRequest extends FormRequest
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
            'nama_bank' => ['required', 'string', 'max:60'],
            'no_rekening' => ['required', 'string', 'regex:/^[0-9]{5,30}$/'],
            'atas_nama' => ['required', 'string', 'max:120'],
            'detail' => ['required', 'array', 'min:1', 'max:50'],
            'detail.*.id_rab' => ['required', 'integer', 'exists:pengajuan_rab,id_rab'],
            'detail.*.no_rincian' => ['required', 'integer', 'min:1'],
            'detail.*.jumlah' => ['required', 'numeric', 'gt:0', 'max:99999999999999'],
            'detail.*.keterangan' => ['nullable', 'string', 'max:255'],
            'detail.*.bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'no_rekening.regex' => 'Nomor rekening hanya boleh berisi angka (5-30 digit).',
            'detail.*.bukti.required' => 'Setiap rincian wajib melampirkan bukti pengeluaran.',
        ];
    }
}
