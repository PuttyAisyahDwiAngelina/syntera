<?php

namespace App\Http\Controllers;

use App\Http\Requests\BuatLaporanRequest;
use App\Jobs\GenerateLaporanJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Laporan disusun di antrean (GenerateLaporanJob); klien memantau status lalu mengambil hasilnya. */
class LaporanController extends Controller
{
    public function buat(BuatLaporanRequest $request): JsonResponse
    {
        $token = (string) Str::uuid();
        $user = $request->user();

        Cache::put(GenerateLaporanJob::kunciCache($token), [
            'status' => 'menunggu',
            'jenis' => $request->validated('jenis'),
            'pemilik' => $user->id_user,
            'diminta_pada' => now()->toIso8601String(),
        ], now()->addDay());

        GenerateLaporanJob::dispatch($token, $request->validated('jenis'), [
            'dari' => $request->validated('dari'),
            'sampai' => $request->validated('sampai'),
            'id_kegiatan' => $request->validated('id_kegiatan'),
        ], $user->id_user);

        return response()->json(['token' => $token, 'status' => 'menunggu'], 202);
    }

    public function status(string $token): JsonResponse
    {
        $info = $this->infoMilikPengguna($token);

        return response()->json(collect($info)->except(['berkas', 'xlsx', 'pdf', 'nama_xlsx', 'nama_pdf', 'pemilik'])->merge([
            'dapat_diunduh' => ($info['status'] ?? null) === 'selesai',
        ])->all());
    }

    /** AE-02: unduh hasil laporan dalam format Excel atau PDF (hanya oleh peminta laporan). */
    public function unduh(string $token, string $format): StreamedResponse
    {
        abort_unless(in_array($format, ['xlsx', 'pdf'], true), 404);

        $info = $this->infoMilikPengguna($token);

        abort_unless(($info['status'] ?? null) === 'selesai' && isset($info[$format]), 409, 'Laporan belum selesai disusun.');
        abort_unless(Storage::disk('local')->exists($info[$format]), 404, 'Berkas laporan tidak ditemukan.');

        return Storage::disk('local')->download($info[$format], $info['nama_'.$format] ?? "laporan.{$format}");
    }

    public function hasil(string $token): JsonResponse
    {
        $info = $this->infoMilikPengguna($token);

        if (($info['status'] ?? null) !== 'selesai') {
            return response()->json(['pesan' => 'Laporan belum selesai disusun.', 'status' => $info['status'] ?? 'tidak diketahui'], 409);
        }

        abort_unless(Storage::disk('local')->exists($info['berkas']), 404, 'Berkas laporan tidak ditemukan.');

        return response()->json(json_decode(Storage::disk('local')->get($info['berkas']), true, 512, JSON_THROW_ON_ERROR));
    }

    /** @return array<string, mixed> */
    private function infoMilikPengguna(string $token): array
    {
        $info = Cache::get(GenerateLaporanJob::kunciCache($token));

        // Laporan hanya dapat dibaca oleh peminta; kesamaan respons 404 mencegah penebakan token.
        abort_if($info === null || (int) $info['pemilik'] !== (int) request()->user()->id_user, 404, 'Laporan tidak ditemukan.');

        return $info;
    }
}
