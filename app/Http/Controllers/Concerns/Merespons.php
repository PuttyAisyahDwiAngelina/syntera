<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/** Jawaban seragam: JSON untuk klien fetch/Alpine, redirect + flash untuk form biasa dan Livewire. */
trait Merespons
{
    /** @param  array<string, mixed>  $data */
    protected function sukses(string $pesan, array $data = [], int $kode = 200): JsonResponse|RedirectResponse
    {
        if (request()->expectsJson()) {
            return response()->json(['pesan' => $pesan, 'data' => $data], $kode);
        }

        return back()->with('sukses', $pesan);
    }
}
