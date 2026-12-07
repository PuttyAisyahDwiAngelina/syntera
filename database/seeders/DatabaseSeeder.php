<?php

namespace Database\Seeders;

use App\Enums\KegiatanStatus;
use App\Enums\Peran;
use App\Enums\RabStatus;
use App\Enums\ReimbursementStatus;
use App\Enums\TipeAkun;
use App\Models\Akun;
use App\Models\Invoice;
use App\Models\Kegiatan;
use App\Models\KategoriAnggaran;
use App\Models\PenerimaanDanaSponsor;
use App\Models\PengajuanRab;
use App\Models\Pengeluaran;
use App\Models\RealisasiRab;
use App\Models\Reimbursement;
use App\Models\Sponsor;
use App\Models\User;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Data contoh kantor Cabang dan kantor Utama, tahun kegiatan 2026.
 * Kata sandi akun demo diambil dari env SEED_PASSWORD (default hanya untuk lingkungan lokal).
 */
class DatabaseSeeder extends Seeder
{
    private const TAHUN = 2026;

    /** @var array<string, User> */
    private array $user = [];

    /** @var array<string, Kegiatan> */
    private array $kegiatan = [];

    /** @var array<string, Vendor> */
    private array $vendor = [];

    /** @var array<string, Sponsor> */
    private array $sponsor = [];

    public function run(): void
    {
        DB::transaction(function () {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $this->seedPeranDanPengguna();
            $this->seedAkunDanKategori();
            $this->seedVendorDanSponsor();
            $this->seedKegiatan();
            $this->seedRabSeminarGizi();     // RAB disetujui + realisasi + invoice + reimbursement
            $this->seedRabWorkshop();        // dua versi: AB-01
            $this->seedRabPublicSpeaking();  // RAB diajukan, menunggu Utama
            $this->seedDanaSponsor();        // AB-10
        });
    }

    private function seedPeranDanPengguna(): void
    {
        foreach (Peran::cases() as $peran) {
            Role::findOrCreate($peran->value, 'web');
        }

        $sandi = env('SEED_PASSWORD', 'SynteraDemo#2026');

        $daftar = [
            'dimas' => ['Dimas Pratama', 'dimas.pratama@cabang.example', Peran::Cabang],
            'ayu' => ['Ayu Lestari', 'ayu.lestari@cabang.example', Peran::Cabang],
            'rina' => ['Rina Kartika', 'rina.kartika@utama.example', Peran::Utama],   // bendahara Utama
            'budi' => ['Budi Santoso', 'budi.santoso@utama.example', Peran::Utama],   // pengurus Utama (pencair dana)
        ];

        foreach ($daftar as $kunci => [$nama, $email, $peran]) {
            $user = User::create([
                'nama_lengkap' => $nama,
                'email' => $email,
                'password' => $sandi,
                'is_aktif' => true,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole($peran->value);
            $this->user[$kunci] = $user;
        }
    }

    private function seedAkunDanKategori(): void
    {
        $akun = [
            ['1-1000', 'Kas Utama', TipeAkun::Aset],
            ['2-1100', 'Dana Sponsor Diterima di Muka', TipeAkun::Liabilitas],
            ['4-1000', 'Pendapatan Sponsor', TipeAkun::Pendapatan],
            ['5-1000', 'Beban Konsumsi', TipeAkun::Beban],
            ['5-2000', 'Beban Cetak dan Publikasi', TipeAkun::Beban],
            ['5-3000', 'Beban Sewa Tempat dan Perlengkapan', TipeAkun::Beban],
            ['5-4000', 'Beban Honorarium Narasumber', TipeAkun::Beban],
            ['5-5000', 'Beban Transportasi dan Akomodasi', TipeAkun::Beban],
            ['5-6000', 'Beban Dokumentasi dan Lain-lain', TipeAkun::Beban],
        ];

        foreach ($akun as [$kode, $nama, $tipe]) {
            Akun::create(['kode_akun' => $kode, 'nama_akun' => $nama, 'tipe' => $tipe]);
        }

        $kategori = [
            ['KON', 'Konsumsi', '5-1000'],
            ['CTK', 'Cetak dan Publikasi', '5-2000'],
            ['SWA', 'Sewa Ruang dan Perlengkapan', '5-3000'],
            ['HNR', 'Honorarium Narasumber/Instruktur', '5-4000'],
            ['TRN', 'Transportasi dan Akomodasi', '5-5000'],
            ['DOK', 'Dokumentasi', '5-6000'],
            ['LLN', 'Lain-lain', '5-6000'],
        ];

        foreach ($kategori as [$kode, $nama, $kodeAkun]) {
            KategoriAnggaran::create([
                'id_akun' => Akun::where('kode_akun', $kodeAkun)->value('id_akun'),
                'kode_kategori' => $kode,
                'nama_kategori' => $nama,
            ]);
        }
    }

    private function seedVendorDanSponsor(): void
    {
        $vendor = [
            'katering' => ['Katering Sehat Boga', 'Jl. Gelora Raya No. 12, Jakarta Pusat', ['021-5550101', '0812-1111-0001']],
            'cetak' => ['CV Cetak Jaya', 'Jl. Percetakan Negara No. 45, Jakarta Pusat', ['021-5550202']],
            'graha' => ['Graha Prestasi Nusantara', 'Kompleks Olahraga Senayan Blok C, Jakarta Pusat', ['021-5550303', '0813-2222-0003']],
            'studio' => ['Studio Lensa Prima', 'Jl. Kemang Selatan No. 8, Jakarta Selatan', ['0811-3333-0004']],
        ];

        foreach ($vendor as $kunci => [$nama, $alamat, $telepon]) {
            $v = Vendor::create(['nama_vendor' => $nama, 'alamat' => $alamat]);
            foreach ($telepon as $no) {
                $v->telepon()->create(['no_telp' => $no]);
            }
            $this->vendor[$kunci] = $v;
        }

        $sponsor = [
            'nusantara' => ['PT Nusantara Sehat Sejahtera', 'Jl. Jenderal Sudirman Kav. 21, Jakarta Selatan', ['021-5290101']],
            'mitra' => ['Bank Mitra Olahraga Nasional', 'Jl. M.H. Thamrin No. 3, Jakarta Pusat', ['021-5290202', '0815-4444-0002']],
        ];

        foreach ($sponsor as $kunci => [$nama, $alamat, $telepon]) {
            $s = Sponsor::create(['nama_sponsor' => $nama, 'alamat' => $alamat]);
            foreach ($telepon as $no) {
                $s->telepon()->create(['no_telp' => $no]);
            }
            $this->sponsor[$kunci] = $s;
        }
    }

    private function seedKegiatan(): void
    {
        $daftar = [
            'gizi' => ['Seminar Gizi Atlet', 'Seminar nutrisi dan pemulihan bagi atlet muda binaan Cabang.', '2026-11-09', '2026-11-20', KegiatanStatus::Berjalan],
            'fotografi' => ['Workshop Fotografi Produk', 'Pelatihan dokumentasi dan fotografi produk merchandise olimpiade.', '2026-11-23', '2026-11-25', KegiatanStatus::Direncanakan],
            'speaking' => ['Pelatihan Public Speaking', 'Pelatihan berbicara di depan umum bagi pengurus dan duta Cabang.', '2026-12-07', '2026-12-09', KegiatanStatus::Direncanakan],
        ];

        foreach ($daftar as $kunci => [$nama, $deskripsi, $mulai, $selesai, $status]) {
            $this->kegiatan[$kunci] = Kegiatan::create([
                'nama_kegiatan' => $nama,
                'deskripsi' => $deskripsi,
                'tahun' => self::TAHUN,
                'tgl_mulai' => $mulai,
                'tgl_selesai' => $selesai,
                'status' => $status,
            ]);
        }
    }

    /**
     * Membuat satu versi RAB beserta rincian, lalu menerapkan keputusan Utama bila ada.
     * Rincian dibuat saat RAB masih berstatus "diajukan" karena RAB disetujui terkunci (AB-02).
     *
     * @param  list<array{0:string,1:string,2:float|int,3:string,4:float|int}>  $rincian  [kode kategori, uraian, kuantitas, satuan, harga]
     */
    private function buatRab(
        Kegiatan $kegiatan,
        User $pengaju,
        int $versi,
        array $rincian,
        RabStatus $statusAkhir,
        ?User $pemutus = null,
        ?string $catatan = null,
        ?string $tglDiajukan = null,
        ?string $tglKeputusan = null,
    ): PengajuanRab {
        $rab = PengajuanRab::create([
            'id_kegiatan' => $kegiatan->id_kegiatan,
            'id_user' => $pengaju->id_user,
            'versi' => $versi,
            'status' => RabStatus::Diajukan,
            'tgl_diajukan' => Carbon::parse($tglDiajukan ?? '2026-11-01 09:00:00'),
        ]);

        foreach ($rincian as $i => [$kodeKategori, $uraian, $kuantitas, $satuan, $harga]) {
            $rab->rincian()->create([
                'no_rincian' => $i + 1,
                'id_kategori' => KategoriAnggaran::where('kode_kategori', $kodeKategori)->value('id_kategori'),
                'uraian' => $uraian,
                'kuantitas' => $kuantitas,
                'satuan' => $satuan,
                'harga_satuan' => $harga,
            ]);
        }

        if ($statusAkhir !== RabStatus::Diajukan) {
            $rab->update([
                'status' => $statusAkhir,
                'id_penyetuju' => $pemutus?->id_user,
                'catatan_utama' => $catatan,
                'tgl_keputusan' => Carbon::parse($tglKeputusan ?? '2026-11-03 10:00:00'),
            ]);
        }

        return $rab->refresh();
    }

    private function seedRabSeminarGizi(): void
    {
        $kegiatan = $this->kegiatan['gizi'];

        // KF-010: 3 rincian Rp2.000.000 + Rp1.500.000 + Rp3.000.000 = Rp6.500.000
        $rab = $this->buatRab(
            $kegiatan,
            $this->user['dimas'],
            1,
            [
                ['KON', 'Konsumsi peserta dan panitia', 40, 'porsi', 50000],
                ['CTK', 'Cetak materi dan spanduk', 1, 'paket', 1500000],
                ['SWA', 'Sewa ruang dan perlengkapan', 1, 'paket', 3000000],
            ],
            RabStatus::Disetujui,
            $this->user['rina'],
            'Anggaran wajar dan sesuai pagu kegiatan.',
            '2026-11-01 09:00:00',
            '2026-11-03 10:00:00',
        );

        // Pengeluaran terealisasi Rp4.000.000 (sisa pos Konsumsi Rp1.000.000, sesuai contoh KF-020).
        $this->catatPengeluaran($kegiatan, $rab, 1, $this->vendor['katering'], '2026-11-10', 1000000,
            'Konsumsi hari pertama', 'SB-2026-0112');
        $this->catatPengeluaran($kegiatan, $rab, 2, $this->vendor['cetak'], '2026-11-11', 1500000,
            'Cetak materi seminar dan spanduk', 'INV-2026-0044');
        $this->catatPengeluaran($kegiatan, $rab, 3, $this->vendor['graha'], '2026-11-12', 1500000,
            'Uang muka sewa ruang dan perlengkapan', 'GPN/11/2026/031');

        // Reimbursement #1: sudah selesai (disetujui Rina, dicairkan Budi).
        $r1 = $this->buatReimbursement($kegiatan, $rab, 2, 1500000, 'Cetak materi seminar dan spanduk (dibayar pribadi)');
        $r1->update([
            'status' => ReimbursementStatus::Disetujui,
            'id_penyetuju' => $this->user['rina']->id_user,
            'tgl_keputusan' => Carbon::parse('2026-11-13 11:00:00'),
        ]);
        $r1->update([
            'status' => ReimbursementStatus::Dicairkan,
            'id_pencair' => $this->user['budi']->id_user,
            'tgl_dicairkan' => Carbon::parse('2026-11-14 14:00:00'),
            'no_bukti_pencairan' => 'TRF-Utama-2026-1114-001',
        ]);

        // Reimbursement #2: disetujui Rina, menunggu pencairan (Utama mana pun boleh mencairkan, termasuk penyetujunya).
        $r2 = $this->buatReimbursement($kegiatan, $rab, 1, 1000000, 'Konsumsi hari pertama (dibayar pribadi)');
        $r2->update([
            'status' => ReimbursementStatus::Disetujui,
            'id_penyetuju' => $this->user['rina']->id_user,
            'tgl_keputusan' => Carbon::parse('2026-11-16 09:30:00'),
        ]);
    }

    private function seedRabWorkshop(): void
    {
        $kegiatan = $this->kegiatan['fotografi'];

        // Versi 1: dikembalikan Utama untuk direvisi (total Rp4.000.000, sesuai contoh KF-012).
        $this->buatRab(
            $kegiatan,
            $this->user['ayu'],
            1,
            [
                ['HNR', 'Honorarium instruktur fotografi', 1, 'orang', 2000000],
                ['KON', 'Konsumsi peserta', 25, 'porsi', 40000],
                ['DOK', 'Dokumentasi kegiatan', 1, 'paket', 1000000],
            ],
            RabStatus::PerluRevisi,
            $this->user['rina'],
            'Mohon sesuaikan honorarium dan jumlah peserta; peserta terdaftar 30 orang.',
            '2026-11-05 13:00:00',
            '2026-11-06 15:00:00',
        );

        // Versi 2: hasil revisi, diajukan ulang; versi 1 tetap tersimpan (AB-01).
        $this->buatRab(
            $kegiatan,
            $this->user['ayu'],
            2,
            [
                ['HNR', 'Honorarium instruktur fotografi', 1, 'orang', 2250000],
                ['KON', 'Konsumsi peserta', 30, 'porsi', 40000],
                ['DOK', 'Dokumentasi kegiatan', 1, 'paket', 1000000],
            ],
            RabStatus::Diajukan,
            null,
            null,
            '2026-11-09 10:00:00',
        );
    }

    private function seedRabPublicSpeaking(): void
    {
        $this->buatRab(
            $this->kegiatan['speaking'],
            $this->user['dimas'],
            1,
            [
                ['HNR', 'Honorarium pelatih public speaking', 1, 'orang', 2500000],
                ['SWA', 'Sewa ruang pelatihan', 1, 'paket', 1500000],
                ['KON', 'Konsumsi peserta', 45, 'porsi', 40000],
                ['CTK', 'Cetak modul pelatihan', 1, 'paket', 700000],
            ],
            RabStatus::Diajukan,
            null,
            null,
            '2026-11-12 08:30:00',
        );
    }

    private function seedDanaSponsor(): void
    {
        // KF-040: dicatat sebagai liabilitas. Seminar Gizi: diterima Rp10.000.000, biaya terealisasi
        // Rp4.000.000 -> pendapatan diakui Rp4.000.000, sisa Rp6.000.000 tetap liabilitas (KF-041).
        PenerimaanDanaSponsor::create([
            'id_sponsor' => $this->sponsor['nusantara']->id_sponsor,
            'id_kegiatan' => $this->kegiatan['gizi']->id_kegiatan,
            'id_user' => $this->user['rina']->id_user,
            'tgl_terima' => '2026-11-05',
            'jumlah_diterima' => 10000000,
            'no_bukti_transfer' => 'TRF-SPN-2026-1105-01',
            'keterangan' => 'Sponsor utama Seminar Gizi Atlet',
        ]);

        // Belum ada biaya terealisasi -> seluruhnya masih liabilitas.
        PenerimaanDanaSponsor::create([
            'id_sponsor' => $this->sponsor['mitra']->id_sponsor,
            'id_kegiatan' => $this->kegiatan['fotografi']->id_kegiatan,
            'id_user' => $this->user['rina']->id_user,
            'tgl_terima' => '2026-11-12',
            'jumlah_diterima' => 5000000,
            'no_bukti_transfer' => 'TRF-SPN-2026-1112-02',
            'keterangan' => 'Dukungan Workshop Fotografi Produk',
        ]);
    }

    private function catatPengeluaran(
        Kegiatan $kegiatan,
        PengajuanRab $rab,
        int $noRincian,
        Vendor $vendor,
        string $tglBayar,
        float|int $total,
        string $deskripsi,
        string $noInvoice,
    ): Pengeluaran {
        $pengeluaran = Pengeluaran::create([
            'id_kegiatan' => $kegiatan->id_kegiatan,
            'id_vendor' => $vendor->id_vendor,
            'id_user' => $this->user['dimas']->id_user,
            'tgl_bayar' => $tglBayar,
            'total_pengeluaran' => $total,
            'deskripsi' => $deskripsi,
            'invoice_diterima' => true,
            'tgl_invoice_diterima' => $tglBayar,
        ]);

        RealisasiRab::create([
            'id_pengeluaran' => $pengeluaran->id_pengeluaran,
            'id_rab' => $rab->id_rab,
            'no_rincian' => $noRincian,
            'jumlah_realisasi' => $total,
        ]);

        // AK-04: invoice tersimpan setelah dikonfirmasi pengguna; status valid ditentukan model (AB-06, AB-07).
        Invoice::create([
            'id_pengeluaran' => $pengeluaran->id_pengeluaran,
            'id_vendor' => $vendor->id_vendor,
            'id_user' => $this->user['dimas']->id_user,
            'no_invoice' => $noInvoice,
            'tgl_invoice' => $tglBayar,
            'total_invoice' => $total,
            'path_file' => 'invoice/2026/11/'.str_replace('/', '-', $noInvoice).'.pdf',
            'dikonfirmasi_pengguna' => true,
            'tgl_dikonfirmasi' => Carbon::parse($tglBayar.' 16:00:00'),
        ]);

        return $pengeluaran;
    }

    private function buatReimbursement(
        Kegiatan $kegiatan,
        PengajuanRab $rab,
        int $noRincian,
        float|int $total,
        string $keterangan,
    ): Reimbursement {
        $reimbursement = Reimbursement::create([
            'id_kegiatan' => $kegiatan->id_kegiatan,
            'id_user' => $this->user['dimas']->id_user,
            'total_diajukan' => $total,
            'status' => ReimbursementStatus::Diajukan,
            'nama_bank' => 'Bank Mandiri',
            'no_rekening' => '1230009876543',
            'atas_nama' => $this->user['dimas']->nama_lengkap,
            'tgl_diajukan' => Carbon::parse('2026-11-12 10:00:00'),
        ]);

        $reimbursement->detail()->create([
            'id_rab' => $rab->id_rab,
            'no_rincian' => $noRincian,
            'jumlah' => $total,
            'keterangan' => $keterangan,
            'path_bukti' => 'bukti/2026/11/reimb-'.$reimbursement->id_reimbursement.'.jpg',
        ]);

        return $reimbursement;
    }
}
