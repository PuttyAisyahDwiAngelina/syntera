<?php

namespace App\Livewire;

use App\Enums\RabStatus;
use App\Enums\ReimbursementStatus;
use App\Enums\KegiatanStatus;
use App\Models\Invoice;
use App\Models\Kegiatan;
use App\Models\PengajuanRab;
use App\Models\Pengeluaran;
use App\Models\Reimbursement;
use App\Models\Vendor;
use App\Services\LaporanService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Dasbor petugas Cabang (KB-02: status RAB dan reimbursement terpantau tanpa bertanya ke Utama).
 * Menampilkan data organisasi (bukan hanya milik satu pengguna), sesuai rancangan dasbor yang disetujui.
 */
#[Title('Dashboard Kegiatan')]
class DasborCabang extends Component
{
    /** Anggaran dianggap "menipis" bila sisa <= 20% dari total RAB disetujui. */
    public const AMBANG_MENIPIS = 0.2;

    /** Kegiatan yang mulai dalam rentang ini tanpa RAB disetujui dianggap mendekati tenggat. */
    public const HARI_TENGGAT = 14;

    /** Pengajuan reimbursement aktif lebih lama dari ini dianggap menunggu lama. */
    public const HARI_MENUNGGU_LAMA = 5;

    /** @return array<string, string> */
    public function getListeners(): array
    {
        $id = auth()->id();

        return [
            "echo-private:pengguna.{$id},.rab.status-berubah" => '$refresh',
            "echo-private:pengguna.{$id},.reimbursement.status-berubah" => '$refresh',
        ];
    }

    public function render(LaporanService $laporan): View
    {
        $hariIni = now()->startOfDay();
        $kegiatanAktif = Kegiatan::aktif()->with(['rabTerbaru'])->orderBy('tgl_mulai')->get();

        // Daftar & kalender hanya memuat kegiatan yang sedang berlangsung atau akan datang; yang tanggalnya sudah lewat tidak ditampilkan.
        $kegiatanBerjalan = $kegiatanAktif->filter(fn (Kegiatan $k) => $k->tgl_selesai->copy()->startOfDay()->gte($hariIni->copy()->startOfDay()))->values();

        // Sisa anggaran per kegiatan dari RAB disetujui (AB-04).
        $anggaran = collect($laporan->realisasiAnggaran()['kegiatan'])->keyBy('id_kegiatan');

        $menipis = $kegiatanAktif
            ->map(fn (Kegiatan $k) => $anggaran->get($k->id_kegiatan))
            ->filter(fn ($a) => $a !== null && $a['total_anggaran'] > 0 && ($a['total_sisa'] / $a['total_anggaran']) <= self::AMBANG_MENIPIS);

        $invoiceBelumDiverifikasi = Pengeluaran::query()->belumBerinvoice()->count()
            + Invoice::query()->where('status_verifikasi', 'menunggu')->count();

        $mendekatiTenggat = $kegiatanAktif->filter(fn (Kegiatan $k) => $k->status === KegiatanStatus::Direncanakan
            && $k->tgl_mulai->between($hariIni, $hariIni->copy()->addDays(self::HARI_TENGGAT))
            && ! $k->rabDisetujui()->exists())->count();

        $menungguLama = Reimbursement::query()->aktif()
            ->where('tgl_diajukan', '<=', now()->subDays(self::HARI_MENUNGGU_LAMA))->count();

        return view('livewire.dasbor-cabang', [
            'statistik' => [
                'kegiatanAktif' => $kegiatanAktif->count(),
                'vendor' => Vendor::query()->count(),
                'reimbursementDicairkan' => (float) Reimbursement::query()->where('status', ReimbursementStatus::Dicairkan->value)->sum('total_diajukan'),
                'pengeluaranBulanIni' => (float) Pengeluaran::query()->whereBetween('tgl_bayar', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('total_pengeluaran'),
                'invoiceBelumDiverifikasi' => $invoiceBelumDiverifikasi,
                'rabPerluRevisi' => PengajuanRab::query()->versiTerbaru()->where('status', RabStatus::PerluRevisi->value)->count(),
                'reimbursementMenunggu' => Reimbursement::query()->aktif()->count(),
                'sisaMenipis' => (float) $menipis->sum('total_sisa'),
                'jumlahMenipis' => $menipis->count(),
            ],
            'grafikPengeluaran' => $this->perBulan(Pengeluaran::query(), 'tgl_bayar', 'total_pengeluaran'),
            'grafikReimbursement' => $this->perBulan(Reimbursement::query(), 'tgl_diajukan', 'total_diajukan'),
            'tahun' => now()->year,
            'kalender' => $this->kalender($hariIni, $kegiatanBerjalan),
            'daftarKegiatan' => $kegiatanBerjalan->take(5)->map(fn (Kegiatan $k) => $this->barisKegiatan($k, $hariIni, $anggaran->get($k->id_kegiatan))),
            'mendekatiTenggat' => $mendekatiTenggat,
            'menungguLama' => $menungguLama,
            'hariTenggat' => self::HARI_TENGGAT,
            'hariMenungguLama' => self::HARI_MENUNGGU_LAMA,
        ]);
    }

    /**
     * Jumlah per bulan (Jan–Des) pada tahun berjalan.
     *
     * @return list<float>
     */
    private function perBulan($query, string $kolomTanggal, string $kolomNilai): array
    {
        return \App\Support\StatistikBulanan::jumlahPerBulan($query, $kolomTanggal, $kolomNilai);
    }

    /**
     * Kalender bulan berjalan (minggu dimulai Minggu); hari yang memiliki kegiatan ditandai.
     *
     * @param  \Illuminate\Support\Collection<int, Kegiatan>  $kegiatan
     * @return array{judul:string,minggu:list<list<array{hari:int,hariIni:bool,adaKegiatan:bool}|null>>}
     */
    private function kalender(Carbon $hariIni, $kegiatan): array
    {
        $awal = $hariIni->copy()->startOfMonth();
        $jumlahHari = $awal->daysInMonth;

        $hariKegiatan = [];
        foreach ($kegiatan as $k) {
            for ($d = 1; $d <= $jumlahHari; $d++) {
                $tanggal = $awal->copy()->day($d);
                if ($tanggal->between($k->tgl_mulai->startOfDay(), $k->tgl_selesai->startOfDay())) {
                    $hariKegiatan[$d] = true;
                }
            }
        }

        $sel = array_fill(0, $awal->dayOfWeek, null); // dayOfWeek: 0 = Minggu
        for ($d = 1; $d <= $jumlahHari; $d++) {
            $sel[] = ['hari' => $d, 'hariIni' => $d === $hariIni->day, 'adaKegiatan' => isset($hariKegiatan[$d])];
        }
        while (count($sel) % 7 !== 0) {
            $sel[] = null;
        }

        return ['judul' => $awal->translatedFormat('F Y'), 'minggu' => array_chunk($sel, 7)];
    }

    /**
     * @param  array<string, mixed>|null  $anggaran  hasil LaporanService::realisasiAnggaran untuk kegiatan ini
     * @return array<string, mixed>
     */
    private function barisKegiatan(Kegiatan $k, Carbon $hariIni, ?array $anggaran): array
    {
        $berlangsung = $hariIni->between($k->tgl_mulai->startOfDay(), $k->tgl_selesai->startOfDay());
        $selisihHari = (int) round($hariIni->diffInDays($k->tgl_mulai->startOfDay(), false));

        $rentang = $k->tgl_mulai->isSameMonth($k->tgl_selesai)
            ? $k->tgl_mulai->format('d').'–'.$k->tgl_selesai->translatedFormat('d M Y')
            : $k->tgl_mulai->translatedFormat('d M').' – '.$k->tgl_selesai->translatedFormat('d M Y');

        $rab = $k->rabTerbaru;
        $infoRab = match (true) {
            $anggaran !== null => 'Sisa RAB '.\App\Support\Format::rupiah($anggaran['total_sisa'], true),
            $rab === null => 'RAB belum disusun',
            default => 'RAB '.mb_strtolower($rab->status->label()),
        };

        return [
            'nama' => $k->nama_kegiatan,
            'berlangsung' => $berlangsung,
            'tanggalLencana' => $berlangsung ? $hariIni : $k->tgl_mulai,
            'rentang' => $rentang,
            'infoRab' => $berlangsung ? null : $infoRab,
            'penanda' => $berlangsung ? 'Berlangsung' : 'H-'.max(0, $selisihHari),
            'dekat' => ! $berlangsung && $selisihHari <= self::HARI_TENGGAT,
        ];
    }
}
