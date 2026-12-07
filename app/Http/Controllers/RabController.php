<?php

namespace App\Http\Controllers;

use App\Enums\RabStatus;
use App\Http\Controllers\Concerns\Merespons;
use App\Http\Requests\BuatRabRequest;
use App\Http\Requests\KeputusanRabRequest;
use App\Http\Requests\RincianRabRequest;
use App\Models\PengajuanRab;
use App\Services\RabService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RabController extends Controller
{
    use Merespons;

    public function __construct(private readonly RabService $rab)
    {
    }

    /** KF-013 (Utama: daftar diajukan) dan KF-002/KP-02 (Cabang: status RAB miliknya). */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', PengajuanRab::class);

        $user = $request->user();

        $daftar = PengajuanRab::query()
            ->with(['kegiatan:id_kegiatan,nama_kegiatan', 'pengaju:id_user,nama_lengkap', 'ringkasanTotal'])
            ->when($user->isUtama() && ! $user->isCabang(), fn ($q) => $q->where('status', '!=', RabStatus::Draf->value))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest('id_rab')
            ->paginate(20);

        return response()->json($daftar);
    }

    public function show(PengajuanRab $rab): JsonResponse
    {
        Gate::authorize('view', $rab);

        $rab->load(['kegiatan', 'pengaju:id_user,nama_lengkap', 'penyetuju:id_user,nama_lengkap', 'rincian.kategori']);

        return response()->json([
            'rab' => $rab,
            'total_rab' => $rab->total_rab,
            // KF-012: riwayat semua versi tetap dapat dibaca.
            'riwayat_versi' => PengajuanRab::query()
                ->where('id_kegiatan', $rab->id_kegiatan)
                ->orderBy('versi')
                ->get(['id_rab', 'versi', 'status', 'tgl_diajukan', 'tgl_keputusan']),
        ]);
    }

    public function store(BuatRabRequest $request): JsonResponse|RedirectResponse
    {
        $rab = $this->rab->buat($request->user(), (int) $request->validated('id_kegiatan'), $request->validated('rincian'));

        return $this->sukses('RAB berhasil disusun sebagai draf.', ['id_rab' => $rab->id_rab, 'total_rab' => $rab->total_rab], 201);
    }

    public function update(RincianRabRequest $request, PengajuanRab $rab): JsonResponse|RedirectResponse
    {
        $diperbarui = $this->rab->perbaruiDraf($request->user(), $rab, $request->validated('rincian'));

        return $this->sukses('Draf RAB diperbarui.', ['id_rab' => $diperbarui->id_rab, 'total_rab' => $diperbarui->total_rab]);
    }

    public function revisi(RincianRabRequest $request, PengajuanRab $rab): JsonResponse|RedirectResponse
    {
        $baru = $this->rab->revisi($request->user(), $rab, $request->validated('rincian'));

        return $this->sukses("RAB versi {$baru->versi} dibuat; versi sebelumnya tetap tersimpan.", [
            'id_rab' => $baru->id_rab,
            'versi' => $baru->versi,
            'total_rab' => $baru->total_rab,
        ], 201);
    }

    public function ajukan(PengajuanRab $rab): JsonResponse|RedirectResponse
    {
        $diajukan = $this->rab->ajukan(request()->user(), $rab);

        return $this->sukses('RAB diajukan ke Utama.', ['id_rab' => $diajukan->id_rab, 'status' => $diajukan->status->value]);
    }

    public function putuskan(KeputusanRabRequest $request, PengajuanRab $rab): JsonResponse|RedirectResponse
    {
        $hasil = $this->rab->putuskan($request->user(), $rab, $request->validated('keputusan'), $request->validated('catatan'));

        return $this->sukses('Keputusan RAB tersimpan: '.$hasil->status->label().'.', [
            'id_rab' => $hasil->id_rab,
            'status' => $hasil->status->value,
        ]);
    }
}
