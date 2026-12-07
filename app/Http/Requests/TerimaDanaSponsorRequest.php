<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** KF-040: pencatatan penerimaan dana sponsor. */
class TerimaDanaSponsorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'id_sponsor' => ['required', 'integer', 'exists:sponsor,id_sponsor'],
            'id_kegiatan' => ['required', 'integer', 'exists:kegiatan,id_kegiatan'],
            'tgl_terima' => ['required', 'date', 'before_or_equal:today'],
            'jumlah_diterima' => ['required', 'numeric', 'gt:0', 'max:99999999999999'],
            'no_bukti_transfer' => ['nullable', 'string', 'max:60'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }
}
