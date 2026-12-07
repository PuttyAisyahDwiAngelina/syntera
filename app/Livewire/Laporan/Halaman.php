<?php

namespace App\Livewire\Laporan;

use App\Jobs\GenerateLaporanJob;
use App\Livewire\Concerns\MenanganiAturan;
use App\Models\Kegiatan;
use App\Services\LaporanExporter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Laporan keuangan (KF-035, KF-036): laba rugi, realisasi anggaran, dan pengeluaran/reimbursement.
 * Laporan disusun di antrean (GenerateLaporanJob); halaman memantau status lalu menampilkan hasil dan tautan Excel/PDF.
 */
#[Title('Laporan Keuangan')]
class Halaman extends Component
{
    use MenanganiAturan;

    public string $jenis = 'laba_rugi';

    public string $dari = '';

    public string $sampai = '';

    public ?int $idKegiatan = null;

    public ?string $token = null;

    /** Daftar akun perkiraan tampil di atas sebelum laporan disusun; disembunyikan setelah "Susun Laporan" diklik. */
    public bool $akunTerlihat = true;

    public function mount(): void
    {
        Gate::authorize('sebagai-utama');

        $this->dari = now()->startOfMonth()->toDateString();
        $this->sampai = now()->toDateString();
    }

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'jenis' => ['required', 'in:laba_rugi,realisasi_anggaran,pengeluaran'],
            'dari' => ['required_unless:jenis,realisasi_anggaran', 'nullable', 'date'],
            'sampai' => ['required_unless:jenis,realisasi_anggaran', 'nullable', 'date', 'after_or_equal:dari'],
            'idKegiatan' => ['nullable', 'integer', 'exists:kegiatan,id_kegiatan'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return ['dari' => 'tanggal awal', 'sampai' => 'tanggal akhir', 'idKegiatan' => 'kegiatan'];
    }

    public function tampilkanAkun(): void
    {
        $this->akunTerlihat = true;
    }

    public function susun(): void
    {
        $this->validate();

        $this->akunTerlihat = false;
        $this->token = (string) Str::uuid();

        Cache::put(GenerateLaporanJob::kunciCache($this->token), [
            'status' => 'menunggu',
            'jenis' => $this->jenis,
            'pemilik' => auth()->id(),
            'diminta_pada' => now()->toIso8601String(),
        ], now()->addDay());

        GenerateLaporanJob::dispatch($this->token, $this->jenis, [
            'dari' => $this->jenis === 'realisasi_anggaran' ? null : $this->dari,
            'sampai' => $this->jenis === 'realisasi_anggaran' ? null : $this->sampai,
            'id_kegiatan' => $this->idKegiatan,
        ], auth()->id());

        unset($this->info, $this->hasil);
    }

    /** @return array<string, mixed>|null */
    #[Computed]
    public function info(): ?array
    {
        if ($this->token === null) {
            return null;
        }

        $info = Cache::get(GenerateLaporanJob::kunciCache($this->token));

        // Hanya peminta yang dapat melihat laporannya.
        return $info !== null && (int) $info['pemilik'] === (int) auth()->id() ? $info : null;
    }

    /** @return array<string, mixed>|null */
    #[Computed]
    public function hasil(): ?array
    {
        $info = $this->info;

        if (($info['status'] ?? null) !== 'selesai' || ! Storage::disk('local')->exists($info['berkas'])) {
            return null;
        }

        return json_decode(Storage::disk('local')->get($info['berkas']), true, 512, JSON_THROW_ON_ERROR);
    }

    public function render(): View
    {
        $info = $this->info;
        $berjalan = in_array($info['status'] ?? null, ['menunggu', 'berjalan'], true);

        return view('livewire.laporan.halaman', [
            'kegiatan' => Kegiatan::query()->orderByDesc('tgl_mulai')->get(['id_kegiatan', 'nama_kegiatan']),
            'infoStatus' => $info,
            'laporan' => $this->hasil,
            'berjalan' => $berjalan,
            // Antrean database memerlukan worker; beri petunjuk bila menunggu terlalu lama.
            'terlambat' => ($info['status'] ?? null) === 'menunggu'
                && now()->diffInSeconds($info['diminta_pada'] ?? now(), true) > 15,
            'judulLaporan' => LaporanExporter::JUDUL,
        ]);
    }
}
