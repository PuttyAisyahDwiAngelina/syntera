<?php

namespace App\Services;

use App\Models\Kegiatan;
use App\Models\PenerimaanDanaSponsor;
use App\Models\Sponsor;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * KF-040 / KF-041 / AB-10: dana sponsor dicatat sebagai LIABILITAS ("Dana Sponsor Diterima di Muka") saat kas
 * diterima, lalu diakui sebagai PENDAPATAN bertahap sebesar realisasi biaya kegiatan yang didanai.
 *
 * Pengakuan dihitung dari data (tanpa jurnal tersimpan), sehingga selalu konsisten dengan pengeluaran terkini:
 *   pendapatan diakui = min(dana sponsor diterima, biaya terealisasi) sampai tanggal tertentu.
 */
class SponsorService
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    /** Mendaftarkan sponsor baru beserta nomor teleponnya (atribut multivalued). */
    public function daftarkan(User $user, string $nama, ?string $alamat = null, array $telepon = []): Sponsor
    {
        Gate::forUser($user)->authorize('sebagai-utama');

        return DB::transaction(function () use ($user, $nama, $alamat, $telepon) {
            $sponsor = Sponsor::create(['nama_sponsor' => $nama, 'alamat' => $alamat]);

            foreach (array_unique(array_filter(array_map('trim', $telepon))) as $no) {
                $sponsor->telepon()->create(['no_telp' => $no]);
            }

            $this->audit->catat($user, 'sponsor.didaftarkan', $sponsor, null, ['nama_sponsor' => $nama]);

            return $sponsor;
        });
    }

    /**
     * @param  array{id_sponsor:int,id_kegiatan:int,tgl_terima:string,jumlah_diterima:float|int|string,no_bukti_transfer?:?string,keterangan?:?string}  $data
     */
    public function terima(User $user, array $data): PenerimaanDanaSponsor
    {
        Gate::forUser($user)->authorize('sebagai-utama');

        return DB::transaction(function () use ($user, $data) {
            $penerimaan = PenerimaanDanaSponsor::create([
                'id_sponsor' => $data['id_sponsor'],
                'id_kegiatan' => $data['id_kegiatan'],
                'id_user' => $user->id_user,
                'tgl_terima' => $data['tgl_terima'],
                'jumlah_diterima' => $data['jumlah_diterima'],
                'no_bukti_transfer' => $data['no_bukti_transfer'] ?? null,
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            // Saat kas diterima: seluruhnya liabilitas, belum ada pendapatan.
            $this->audit->catat($user, 'sponsor.diterima', $penerimaan, null, [
                'jumlah_diterima' => (string) $penerimaan->jumlah_diterima,
                'akun' => 'Dana Sponsor Diterima di Muka (liabilitas)',
            ]);

            return $penerimaan->refresh();
        });
    }

    /**
     * @return array{diterima:float,biaya_terealisasi:float,pendapatan_diakui:float,dana_diterima_di_muka:float}
     */
    public function pengakuan(Kegiatan $kegiatan, ?CarbonInterface $sampai = null): array
    {
        $diterima = (float) $kegiatan->penerimaanDanaSponsor()
            ->when($sampai, fn ($q) => $q->whereDate('tgl_terima', '<=', $sampai->toDateString()))
            ->sum('jumlah_diterima');

        $biaya = (float) $kegiatan->pengeluaran()
            ->when($sampai, fn ($q) => $q->whereDate('tgl_bayar', '<=', $sampai->toDateString()))
            ->sum('total_pengeluaran');

        $pendapatan = min($diterima, $biaya);

        return [
            'diterima' => round($diterima, 2),
            'biaya_terealisasi' => round($biaya, 2),
            'pendapatan_diakui' => round($pendapatan, 2),
            'dana_diterima_di_muka' => round($diterima - $pendapatan, 2),
        ];
    }
}
