<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\Merespons;
use App\Http\Requests\CatatPengeluaranRequest;
use App\Services\PengeluaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class PengeluaranController extends Controller
{
    use Merespons;

    public function __construct(private readonly PengeluaranService $pengeluaran)
    {
    }

    /** KF-020 / AB-04. */
    public function store(CatatPengeluaranRequest $request): JsonResponse|RedirectResponse
    {
        $dicatat = $this->pengeluaran->catat($request->user(), $request->validated());

        return $this->sukses('Pengeluaran dicatat.', [
            'id_pengeluaran' => $dicatat->id_pengeluaran,
            'total_pengeluaran' => (string) $dicatat->total_pengeluaran,
        ], 201);
    }
}
