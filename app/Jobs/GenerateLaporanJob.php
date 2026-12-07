<?php

namespace App\Jobs;

use App\Services\LaporanExporter;
use App\Services\LaporanService;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

/**
 * Menyusun laporan dan berkas ekspornya di antrean agar permintaan HTTP tidak tertahan (AK-01, AE-02).
 * Hasil: JSON + Excel + PDF di storage/app/private/laporan/{token}.*; status dilacak lewat cache.
 */
class GenerateLaporanJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 180;

    /**
     * @param  array{dari?:string|null,sampai?:string|null,id_kegiatan?:int|null}  $parameter
     */
    public function __construct(
        public string $token,
        public string $jenis,
        public array $parameter,
        public int $idPengguna,
    ) {
    }

    public static function kunciCache(string $token): string
    {
        return 'laporan.'.$token;
    }

    /** @param  array<string, mixed>  $tambahan */
    public static function simpanStatus(string $token, array $tambahan): void
    {
        $lama = Cache::get(self::kunciCache($token), []);
        Cache::put(self::kunciCache($token), array_merge($lama, $tambahan), now()->addDay());
    }

    public function handle(LaporanService $laporan, LaporanExporter $eksporter): void
    {
        self::simpanStatus($this->token, ['status' => 'berjalan']);

        $idKegiatan = $this->parameter['id_kegiatan'] ?? null;
        $dari = ! empty($this->parameter['dari']) ? Carbon::parse($this->parameter['dari']) : null;
        $sampai = ! empty($this->parameter['sampai']) ? Carbon::parse($this->parameter['sampai']) : null;

        $hasil = match ($this->jenis) {
            'laba_rugi' => $laporan->labaRugi($dari ?? throw new InvalidArgumentException('Periode wajib diisi.'), $sampai ?? throw new InvalidArgumentException('Periode wajib diisi.'), $idKegiatan),
            'realisasi_anggaran' => $laporan->realisasiAnggaran($idKegiatan),
            'pengeluaran' => $laporan->pengeluaran($dari ?? throw new InvalidArgumentException('Periode wajib diisi.'), $sampai ?? throw new InvalidArgumentException('Periode wajib diisi.'), $idKegiatan),
            default => throw new InvalidArgumentException("Jenis laporan tidak dikenal: {$this->jenis}"),
        };

        $hasil['dibuat_pada'] = now()->toIso8601String();
        $berkasJson = "laporan/{$this->token}.json";

        Storage::disk('local')->put($berkasJson, json_encode($hasil, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        $ekspor = $eksporter->tulis($this->token, $hasil);

        self::simpanStatus($this->token, [
            'status' => 'selesai',
            'berkas' => $berkasJson,
            'xlsx' => $ekspor['xlsx'],
            'pdf' => $ekspor['pdf'],
            'nama_xlsx' => LaporanExporter::namaBerkas($hasil, 'xlsx'),
            'nama_pdf' => LaporanExporter::namaBerkas($hasil, 'pdf'),
            'selesai_pada' => now()->toIso8601String(),
        ]);
    }

    public function failed(Throwable $e): void
    {
        self::simpanStatus($this->token, ['status' => 'gagal', 'galat' => $e->getMessage()]);
    }
}
