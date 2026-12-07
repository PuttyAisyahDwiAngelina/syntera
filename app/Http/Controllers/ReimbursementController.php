<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\Merespons;
use App\Http\Requests\AjukanReimbursementRequest;
use App\Http\Requests\CairkanReimbursementRequest;
use App\Http\Requests\KeputusanReimbursementRequest;
use App\Models\Reimbursement;
use App\Services\ReimbursementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReimbursementController extends Controller
{
    use Merespons;

    public function __construct(private readonly ReimbursementService $reimbursement)
    {
    }

    /** KF-031 (Cabang: miliknya) dan KF-032 (Utama: semua). */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Reimbursement::class);

        $user = $request->user();

        $daftar = Reimbursement::query()
            ->with(['kegiatan:id_kegiatan,nama_kegiatan', 'pengaju:id_user,nama_lengkap', 'detail'])
            ->when(! $user->isUtama(), fn ($q) => $q->where('id_user', $user->id_user))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest('id_reimbursement')
            ->paginate(20);

        return response()->json($daftar);
    }

    public function store(AjukanReimbursementRequest $request): JsonResponse|RedirectResponse
    {
        $diajukan = $this->reimbursement->ajukan($request->user(), $request->validated());

        return $this->sukses('Reimbursement diajukan.', [
            'id_reimbursement' => $diajukan->id_reimbursement,
            'total_diajukan' => (string) $diajukan->total_diajukan,
        ], 201);
    }

    public function putuskan(KeputusanReimbursementRequest $request, Reimbursement $reimbursement): JsonResponse|RedirectResponse
    {
        $hasil = $this->reimbursement->putuskan(
            $request->user(),
            $reimbursement,
            $request->validated('keputusan'),
            $request->validated('alasan')
        );

        return $this->sukses('Keputusan reimbursement tersimpan: '.$hasil->status->label().'.', [
            'id_reimbursement' => $hasil->id_reimbursement,
            'status' => $hasil->status->value,
        ]);
    }

    public function cairkan(CairkanReimbursementRequest $request, Reimbursement $reimbursement): JsonResponse|RedirectResponse
    {
        $hasil = $this->reimbursement->cairkan($request->user(), $reimbursement, $request->validated('no_bukti_pencairan'));

        return $this->sukses('Pencairan dana dicatat.', [
            'id_reimbursement' => $hasil->id_reimbursement,
            'status' => $hasil->status->value,
        ]);
    }

    /** Menampilkan berkas bukti sebuah rincian reimbursement; hanya pengaju atau Utama (Policy view). */
    public function bukti(Reimbursement $reimbursement, int $rab, int $noRincian): StreamedResponse
    {
        Gate::authorize('view', $reimbursement);

        $detail = $reimbursement->detail()->where('id_rab', $rab)->where('no_rincian', $noRincian)->firstOrFail();

        abort_if($detail->path_bukti === null || ! Storage::disk('local')->exists($detail->path_bukti), 404, 'Berkas bukti tidak ditemukan.');

        return Storage::disk('local')->response($detail->path_bukti);
    }
}
