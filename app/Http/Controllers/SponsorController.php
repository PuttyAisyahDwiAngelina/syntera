<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\Merespons;
use App\Http\Requests\TerimaDanaSponsorRequest;
use App\Models\Kegiatan;
use App\Services\SponsorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class SponsorController extends Controller
{
    use Merespons;

    public function __construct(private readonly SponsorService $sponsor)
    {
    }

    /** KF-040: dana diterima dicatat sebagai liabilitas, bukan pendapatan. */
    public function terima(TerimaDanaSponsorRequest $request): JsonResponse|RedirectResponse
    {
        $penerimaan = $this->sponsor->terima($request->user(), $request->validated());

        return $this->sukses('Dana sponsor dicatat sebagai liabilitas "Dana Sponsor Diterima di Muka".', [
            'id_penerimaan' => $penerimaan->id_penerimaan,
            'jumlah_diterima' => (string) $penerimaan->jumlah_diterima,
        ], 201);
    }

    /** KF-041: pengakuan pendapatan bertahap sesuai realisasi biaya kegiatan. */
    public function pengakuan(Kegiatan $kegiatan): JsonResponse
    {
        return response()->json([
            'kegiatan' => $kegiatan->nama_kegiatan,
            ...$this->sponsor->pengakuan($kegiatan),
        ]);
    }
}
