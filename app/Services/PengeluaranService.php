<?php

namespace App\Services;

use App\Enums\RabStatus;
use App\Exceptions\AturanBisnisException;
use App\Models\Kegiatan;
use App\Models\PengajuanRab;
use App\Models\Pengeluaran;
use App\Models\RealisasiRab;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** KF-020 / AB-04: pengeluaran tidak boleh melebihi sisa anggaran pos/kategori pada RAB disetujui. */
class PengeluaranService
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    /**
     * @param  array{id_kegiatan:int,id_vendor:int,tgl_bayar:string,total_pengeluaran:float|int|string,deskripsi:string,alokasi:list<array{no_rincian:int,jumlah:float|int|string}>}  $data
     */
    public function catat(User $user, array $data): Pengeluaran
    {
        Gate::forUser($user)->authorize('sebagai-cabang');

        return DB::transaction(function () use ($user, $data) {
            $kegiatan = Kegiatan::query()->findOrFail($data['id_kegiatan']);

            if ($kegiatan->status === \App\Enums\KegiatanStatus::Dibatalkan) {
                throw new AturanBisnisException('Kegiatan ini sudah dibatalkan sehingga pengeluaran tidak dapat dicatat.', 'KF-051');
            }

            // Mengunci baris RAB menserialisasi semua pencatatan pengeluaran pada RAB yang sama,
            // sehingga dua pengeluaran bersamaan tidak sama-sama lolos cek sisa anggaran.
            $rab = PengajuanRab::query()
                ->where('id_kegiatan', $kegiatan->id_kegiatan)
                ->where('status', RabStatus::Disetujui->value)
                ->lockForUpdate()
                ->first();

            if ($rab === null) {
                throw new AturanBisnisException(
                    'Kegiatan belum memiliki RAB yang disetujui; pengeluaran belum dapat dicatat (AB-04).',
                    'AB-04'
                );
            }

            $total = round((float) $data['total_pengeluaran'], 2);

            /** @var \Illuminate\Support\Collection<int, float> $alokasi */
            $alokasi = collect($data['alokasi'])
                ->groupBy(fn (array $baris) => (int) $baris['no_rincian'])
                ->map(fn ($kelompok) => round((float) $kelompok->sum('jumlah'), 2));

            if (abs((float) $alokasi->sum() - $total) > 0.005) {
                throw new AturanBisnisException(
                    'Total alokasi pos RAB ('.$this->rupiah((float) $alokasi->sum()).') harus sama dengan total pengeluaran ('.$this->rupiah($total).').',
                    'AB-04'
                );
            }

            $rincian = $rab->rincian()->with('kategori')->whereIn('no_rincian', $alokasi->keys()->all())->get()->keyBy('no_rincian');

            foreach ($alokasi->keys() as $no) {
                if (! $rincian->has($no)) {
                    throw new AturanBisnisException("Rincian RAB nomor {$no} tidak ditemukan pada RAB yang disetujui.", 'AB-04');
                }
            }

            // Jumlahkan per kategori: AB-04 membatasi per pos/kategori, bukan per baris rincian.
            $perKategori = [];
            foreach ($alokasi as $no => $jumlah) {
                $idKategori = $rincian[$no]->id_kategori;
                $perKategori[$idKategori] = ($perKategori[$idKategori] ?? 0) + $jumlah;
            }

            foreach ($perKategori as $idKategori => $jumlah) {
                $sisa = $rab->sisaPerKategori((int) $idKategori);
                $kelebihan = round($jumlah - $sisa, 2);

                if ($kelebihan > 0.005) {
                    $nama = $rincian->firstWhere('id_kategori', $idKategori)->kategori->nama_kategori;

                    throw new AturanBisnisException(
                        'Melebihi sisa anggaran pos '.$this->rupiah($kelebihan)." (kategori {$nama}).",
                        'AB-04'
                    );
                }
            }

            $pengeluaran = new Pengeluaran(['id_user' => $user->id_user]);
            $pengeluaran->fill([
                'id_kegiatan' => $kegiatan->id_kegiatan,
                'id_vendor' => $data['id_vendor'],
                'tgl_bayar' => $data['tgl_bayar'],
                'total_pengeluaran' => $total,
                'deskripsi' => $data['deskripsi'],
            ])->save();

            foreach ($alokasi as $no => $jumlah) {
                RealisasiRab::create([
                    'id_pengeluaran' => $pengeluaran->id_pengeluaran,
                    'id_rab' => $rab->id_rab,
                    'no_rincian' => $no,
                    'jumlah_realisasi' => $jumlah,
                ]);
            }

            $this->audit->catat($user, 'pengeluaran.dicatat', $pengeluaran, null, [
                'id_kegiatan' => $kegiatan->id_kegiatan,
                'id_vendor' => (int) $data['id_vendor'],
                'total_pengeluaran' => (string) $total,
                'deskripsi' => $data['deskripsi'],
                'alokasi' => $alokasi->all(),
            ]);

            return $pengeluaran->refresh();
        });
    }

    private function rupiah(float $nilai): string
    {
        return 'Rp'.number_format($nilai, 0, ',', '.');
    }
}
