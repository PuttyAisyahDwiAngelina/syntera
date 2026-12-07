<?php

namespace Tests\Feature;

use App\Enums\KegiatanStatus;
use App\Enums\Peran;
use App\Enums\TipeAkun;
use App\Exceptions\AturanBisnisException;
use App\Livewire\Master\DaftarAkun;
use App\Livewire\Master\DataKegiatan;
use App\Livewire\Master\DataVendor;
use App\Livewire\Master\Kategori;
use App\Models\Akun;
use App\Models\JejakAudit;
use App\Models\Kegiatan;
use App\Models\KategoriAnggaran;
use App\Models\Pengeluaran;
use App\Models\Vendor;
use App\Services\InvoiceService;
use App\Services\MasterDataService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    private function layanan(): MasterDataService
    {
        return app(MasterDataService::class);
    }

    // ---- Akun & kategori (KF-050, KF-051, AB-11) ----

    public function test_kode_akun_harus_unik(): void // AB-11
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $this->layanan()->simpanAkun($cabang, null, ['kode_akun' => '5-1000', 'nama_akun' => 'Beban Konsumsi', 'tipe' => 'beban']);

        try {
            $this->layanan()->simpanAkun($cabang, null, ['kode_akun' => '5-1000', 'nama_akun' => 'Dobel', 'tipe' => 'beban']);
            $this->fail('Seharusnya ditolak.');
        } catch (AturanBisnisException $e) {
            $this->assertSame('AB-11', $e->kode);
        }

        $this->assertSame(1, Akun::count());
    }

    public function test_mengubah_akun_dengan_kode_sendiri_diizinkan(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $akun = $this->layanan()->simpanAkun($cabang, null, ['kode_akun' => '5-1000', 'nama_akun' => 'Beban A', 'tipe' => 'beban']);

        $akun = $this->layanan()->simpanAkun($cabang, $akun, ['kode_akun' => '5-1000', 'nama_akun' => 'Beban Konsumsi', 'tipe' => 'beban']);

        $this->assertSame('Beban Konsumsi', $akun->fresh()->nama_akun);
    }

    public function test_kode_kategori_unik_dan_harus_dipetakan_ke_akun_beban(): void // AB-11, KF-051
    {
        $utama = $this->pengguna(Peran::Utama);
        $beban = $this->layanan()->simpanAkun($utama, null, ['kode_akun' => '5-1000', 'nama_akun' => 'Beban', 'tipe' => 'beban']);
        $pendapatan = $this->layanan()->simpanAkun($utama, null, ['kode_akun' => '4-1000', 'nama_akun' => 'Pendapatan Sponsor', 'tipe' => 'pendapatan']);

        $this->layanan()->simpanKategori($utama, null, ['kode_kategori' => 'KON', 'nama_kategori' => 'Konsumsi', 'id_akun' => $beban->id_akun]);

        try {
            $this->layanan()->simpanKategori($utama, null, ['kode_kategori' => 'KON', 'nama_kategori' => 'Lain', 'id_akun' => $beban->id_akun]);
            $this->fail('Kode ganda seharusnya ditolak.');
        } catch (AturanBisnisException $e) {
            $this->assertSame('AB-11', $e->kode);
        }

        $this->expectException(AturanBisnisException::class);
        $this->layanan()->simpanKategori($utama, null, ['kode_kategori' => 'PND', 'nama_kategori' => 'Salah akun', 'id_akun' => $pendapatan->id_akun]);
    }

    public function test_akun_dan_kategori_yang_dipakai_tidak_dapat_dihapus(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kategori = $this->kategori('KON', 'Konsumsi');
        $this->rabDisetujui($this->kegiatan(), $cabang, $this->pengguna(Peran::Utama), [$this->baris($kategori, 'Konsumsi', 1, 1000000)]);

        try {
            $this->layanan()->hapusKategori($cabang, $kategori);
            $this->fail('Kategori yang dipakai RAB seharusnya tidak dapat dihapus.');
        } catch (AturanBisnisException) {
            $this->assertNotNull(KategoriAnggaran::find($kategori->id_kategori));
        }

        $this->expectException(AturanBisnisException::class);
        $this->layanan()->hapusAkun($cabang, $kategori->akun);
    }

    public function test_akun_dan_kategori_yang_tidak_dipakai_dapat_dihapus_dan_tercatat_di_audit(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $akun = $this->layanan()->simpanAkun($cabang, null, ['kode_akun' => '5-9000', 'nama_akun' => 'Sementara', 'tipe' => 'beban']);
        $kategori = $this->layanan()->simpanKategori($cabang, null, ['kode_kategori' => 'TMP', 'nama_kategori' => 'Sementara', 'id_akun' => $akun->id_akun]);

        $this->layanan()->hapusKategori($cabang, $kategori);
        $this->layanan()->hapusAkun($cabang, $akun);

        $this->assertNull(Akun::find($akun->id_akun));
        $this->assertSame(['akun.dibuat', 'kategori.dibuat', 'kategori.dihapus', 'akun.dihapus'], JejakAudit::orderBy('id_audit')->pluck('aksi')->all());
    }

    public function test_tipe_akun_beban_tidak_dapat_diubah_selama_dipakai_kategori(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kategori = $this->kategori();

        $this->expectException(AturanBisnisException::class);
        $this->layanan()->simpanAkun($cabang, $kategori->akun, ['kode_akun' => $kategori->akun->kode_akun, 'nama_akun' => 'X', 'tipe' => TipeAkun::Aset->value]);
    }

    // ---- Vendor ----

    public function test_vendor_disimpan_dengan_banyak_telepon_tanpa_duplikat_dan_dapat_diubah(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);

        $vendor = $this->layanan()->simpanVendor($cabang, null, [
            'nama_vendor' => 'CV Cetak Jaya', 'alamat' => 'Jl. Percetakan No. 45',
            'telepon' => ['021-5550202', ' 021-5550202 ', '', '0812-1111-0001'],
        ]);
        $this->assertEqualsCanonicalizing(['021-5550202', '0812-1111-0001'], $vendor->telepon->pluck('no_telp')->all());

        $vendor = $this->layanan()->simpanVendor($cabang, $vendor, ['nama_vendor' => 'CV Cetak Jaya Utama', 'telepon' => ['021-9999999']]);
        $this->assertSame(['021-9999999'], $vendor->telepon->pluck('no_telp')->all());
        $this->assertSame('CV Cetak Jaya Utama', $vendor->nama_vendor);
    }

    public function test_vendor_dengan_pengeluaran_tidak_dapat_dihapus(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $vendor = $this->vendor();
        Pengeluaran::create([
            'id_kegiatan' => $this->kegiatan()->id_kegiatan, 'id_vendor' => $vendor->id_vendor, 'id_user' => $cabang->id_user,
            'tgl_bayar' => '2026-11-10', 'total_pengeluaran' => 100000, 'deskripsi' => 'X',
        ]);

        $this->expectException(AturanBisnisException::class);
        $this->layanan()->hapusVendor($cabang, $vendor);
    }

    public function test_vendor_tanpa_transaksi_dapat_dihapus_beserta_teleponnya(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $vendor = $this->layanan()->simpanVendor($cabang, null, ['nama_vendor' => 'Vendor Baru', 'telepon' => ['021-1234567']]);

        $this->layanan()->hapusVendor($cabang, $vendor);

        $this->assertNull(Vendor::find($vendor->id_vendor));
        $this->assertSame(0, \App\Models\TeleponVendor::count());
    }

    // ---- Kegiatan ----

    private function dataKegiatan(array $o = []): array
    {
        return array_merge([
            'nama_kegiatan' => 'Pelatihan Wasit', 'deskripsi' => null, 'tahun' => 2026,
            'tgl_mulai' => '2026-12-01', 'tgl_selesai' => '2026-12-03', 'status' => 'direncanakan',
        ], $o);
    }

    public function test_kegiatan_dibuat_dan_tanggal_selesai_tidak_boleh_sebelum_mulai(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);

        $k = $this->layanan()->simpanKegiatan($cabang, null, $this->dataKegiatan());
        $this->assertSame(KegiatanStatus::Direncanakan, $k->status);

        $this->expectException(AturanBisnisException::class);
        $this->layanan()->simpanKegiatan($cabang, null, $this->dataKegiatan(['tgl_selesai' => '2026-11-30']));
    }

    public function test_rentang_kegiatan_tidak_boleh_menjadikan_invoice_di_luar_rentang(): void // AB-06
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kegiatan = $this->kegiatan(); // 2026-11-09 s.d. 2026-11-20
        $pengeluaran = Pengeluaran::create([
            'id_kegiatan' => $kegiatan->id_kegiatan, 'id_vendor' => $this->vendor()->id_vendor, 'id_user' => $cabang->id_user,
            'tgl_bayar' => '2026-11-10', 'total_pengeluaran' => 500000, 'deskripsi' => 'Cetak',
        ]);
        app(InvoiceService::class)->simpan($cabang, [
            'id_pengeluaran' => $pengeluaran->id_pengeluaran, 'no_invoice' => 'INV-1', 'tgl_invoice' => '2026-11-10',
            'total_invoice' => 500000, 'dikonfirmasi_pengguna' => true,
        ]);

        // Memperluas rentang tetap boleh.
        $this->layanan()->simpanKegiatan($cabang, $kegiatan, $this->dataKegiatan(['nama_kegiatan' => $kegiatan->nama_kegiatan, 'tgl_mulai' => '2026-11-01', 'tgl_selesai' => '2026-11-30', 'status' => 'berjalan']));

        // Menyempitkan sehingga invoice (10 Nov) jatuh di luar rentang ditolak.
        try {
            $this->layanan()->simpanKegiatan($cabang, $kegiatan->fresh(), $this->dataKegiatan(['nama_kegiatan' => $kegiatan->nama_kegiatan, 'tgl_mulai' => '2026-11-15', 'tgl_selesai' => '2026-11-30']));
            $this->fail('Seharusnya ditolak.');
        } catch (AturanBisnisException $e) {
            $this->assertSame('AB-06', $e->kode);
        }
    }

    public function test_kegiatan_dengan_rab_tidak_dapat_dihapus_tetapi_yang_kosong_dapat(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $dipakai = $this->kegiatan();
        app(\App\Services\RabService::class)->buat($cabang, $dipakai->id_kegiatan, [$this->baris($this->kategori(), 'Konsumsi', 1, 1000000)]);
        $kosong = $this->layanan()->simpanKegiatan($cabang, null, $this->dataKegiatan());

        try {
            $this->layanan()->hapusKegiatan($cabang, $dipakai);
            $this->fail('Seharusnya ditolak.');
        } catch (AturanBisnisException) {
            $this->assertNotNull(Kegiatan::find($dipakai->id_kegiatan));
        }

        $this->layanan()->hapusKegiatan($cabang, $kosong);
        $this->assertNull(Kegiatan::find($kosong->id_kegiatan));
    }

    public function test_pengguna_tanpa_peran_tidak_dapat_mengelola_data_induk(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->layanan()->simpanVendor($this->pengguna(), null, ['nama_vendor' => 'X']);
    }

    // ---- Halaman ----

    public function test_halaman_dapat_dibuka_cabang_dan_utama_serta_menu_aktif(): void
    {
        foreach ([Peran::Cabang, Peran::Utama] as $peran) {
            $this->actingAs($this->pengguna($peran));
            $this->get(route('master.kegiatan'))->assertOk()->assertSee('Data Kegiatan');
            $this->get(route('master.kategori'))->assertOk()->assertSee('Kategori Anggaran');
            $this->get(route('master.vendor'))->assertOk()->assertSee('Vendor');
        }

        $this->actingAs($this->pengguna(Peran::Cabang))->get(route('dasbor.cabang'))
            ->assertSee(route('master.kegiatan'), false)->assertDontSee('Segera tersedia');
    }

    public function test_tamu_tidak_dapat_membuka_data_induk(): void
    {
        $this->get(route('master.vendor'))->assertRedirect(route('login'));
    }

    public function test_halaman_kegiatan_menambah_dan_menolak_kegiatan_dipakai(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);

        Livewire::actingAs($cabang)->test(DataKegiatan::class)
            ->call('baru')
            ->set('nama', 'Pelatihan Wasit')->set('tahun', '2026')->set('mulai', '2026-12-01')->set('selesai', '2026-12-03')
            ->call('simpan')->assertHasNoErrors()->assertSee('Pelatihan Wasit');

        Livewire::actingAs($cabang)->test(DataKegiatan::class)
            ->call('baru')
            ->set('nama', 'Salah')->set('tahun', '2026')->set('mulai', '2026-12-05')->set('selesai', '2026-12-01')
            ->call('simpan')->assertHasErrors(['selesai']);
    }

    public function test_halaman_kategori_menolak_kode_ganda_dengan_toast(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);
        $kategori = $this->kategori('KON', 'Konsumsi');

        Livewire::actingAs($cabang)->test(Kategori::class)
            ->call('baru')
            ->set('kode', 'KON')->set('nama', 'Konsumsi Lain')->set('idAkun', $kategori->id_akun)
            ->call('simpan')
            ->assertDispatched('toast', tipe: 'galat', pesan: 'Kode kategori "KON" sudah dipakai; kode harus unik (AB-11).');

        $this->assertSame(1, KategoriAnggaran::count());
    }

    public function test_halaman_kategori_mengelola_akun_di_tab_akun(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);

        // Tab "Akun Perkiraan" pada halaman Kategori memakai komponen DaftarAkun yang sama.
        Livewire::actingAs($cabang)->test(Kategori::class)->call('pilihTab', 'akun')->assertSeeLivewire(DaftarAkun::class);

        Livewire::actingAs($cabang)->test(DaftarAkun::class)
            ->call('baru')
            ->set('kode', '5-7000')->set('nama', 'Beban Lain')->set('tipe', 'beban')
            ->call('simpan')->assertHasNoErrors()->assertSee('5-7000');

        $this->assertSame('Beban Lain', Akun::where('kode_akun', '5-7000')->value('nama_akun'));
    }

    public function test_daftar_akun_tidak_menampilkan_kolom_kategori_dan_menolak_kode_ganda(): void // AB-11
    {
        $utama = $this->pengguna(Peran::Utama);
        $this->kategori('KON', 'Konsumsi'); // membuat akun 5-KON yang dipakai satu kategori

        Livewire::actingAs($utama)->test(DaftarAkun::class)
            ->assertSee('Kode')->assertSee('Nama akun')->assertSee('Tipe')
            ->assertDontSee('Kategori')              // kolom jumlah kategori dihapus
            ->call('baru')->set('kode', '5-KON')->set('nama', 'Dobel')->set('tipe', 'beban')
            ->call('simpan')
            ->assertDispatched('toast', tipe: 'galat', pesan: 'Kode akun "5-KON" sudah dipakai; kode harus unik (AB-11).');

        // Akun yang masih dipakai kategori tidak dapat dihapus.
        Livewire::actingAs($utama)->test(DaftarAkun::class)
            ->call('hapus', Akun::where('kode_akun', '5-KON')->value('id_akun'))
            ->assertDispatched('toast', tipe: 'galat');
        $this->assertSame(1, Akun::count());
    }

    public function test_halaman_vendor_menyimpan_banyak_telepon_dan_memvalidasi_format(): void
    {
        $cabang = $this->pengguna(Peran::Cabang);

        Livewire::actingAs($cabang)->test(DataVendor::class)
            ->call('baru')->set('nama', 'Studio Lensa')->set('telepon', ['abc'])
            ->call('simpan')->assertHasErrors(['telepon.0']);

        Livewire::actingAs($cabang)->test(DataVendor::class)
            ->call('baru')->set('nama', 'Studio Lensa')->call('tambahTelepon')->set('telepon', ['0811-3333-0004', '021-5550303'])
            ->call('simpan')->assertHasNoErrors()->assertSee('Studio Lensa')->assertSee('021-5550303, 0811-3333-0004'); // diurutkan menurut kunci tabel (no_telp)
    }
}
