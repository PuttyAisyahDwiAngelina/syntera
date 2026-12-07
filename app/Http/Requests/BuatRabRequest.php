<?php

namespace App\Http\Requests;

/** KF-010: menyusun RAB baru untuk satu kegiatan. */
class BuatRabRequest extends RincianRabRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return array_merge(
            ['id_kegiatan' => ['required', 'integer', 'exists:kegiatan,id_kegiatan']],
            parent::rules()
        );
    }
}
