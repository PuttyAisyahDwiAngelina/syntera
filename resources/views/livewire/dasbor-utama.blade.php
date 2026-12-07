@use('App\Support\Format')

<div>
    <h1 class="judul-halaman mb-4">Dashboard Verifikasi &amp; Keuangan</h1>

    {{-- Kartu statistik --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-kartu-ringkasan nada="biru" judul="RAB Menunggu Verifikasi" :nilai="$statistik['rabMenunggu']" keterangan="Perlu diperiksa" ikon="dokumen" :href="route('rab.daftar', ['status' => 'diajukan'])" />
        <x-kartu-ringkasan nada="langit" judul="Sponsor Aktif" :nilai="$statistik['sponsorAktif']" keterangan="Mendanai kegiatan berjalan" ikon="bangunan" :href="route('sponsor.halaman')" />
        <x-kartu-ringkasan nada="hijau" judul="Dana Sponsor Masuk" :nilai="Format::rupiah($statistik['sponsorMasuk'], true)" :keterangan="'Tahun '.$tahun" ikon="uang" :href="route('sponsor.halaman')" />
        <x-kartu-ringkasan nada="marun" judul="Reimbursement Diproses" :nilai="Format::rupiah($statistik['reimbursementDiproses'], true)" keterangan="Diajukan atau disetujui" ikon="kotak" :href="route('reimbursement.daftar')" />

        <x-kartu-ringkasan nada="oranye" judul="Saldo Kas Berjalan" :nilai="Format::rupiah($statistik['saldoKas'], true)" keterangan="Dana masuk dikurangi pengeluaran" ikon="dompet" />
        <x-kartu-ringkasan nada="merah" judul="RAB Ditolak Bulan Ini" :nilai="$statistik['rabDitolakBulanIni']" :keterangan="now()->translatedFormat('F Y')" ikon="peringatan" :href="route('rab.daftar', ['status' => 'ditolak'])" />
        <x-kartu-ringkasan nada="emas" judul="Reimbursement > 5 Hari" :nilai="$statistik['reimbursementLama']" keterangan="Menunggu lebih lama" ikon="jam" :href="route('reimbursement.daftar')" />
        <x-kartu-ringkasan nada="ungu" judul="Kegiatan Melebihi Anggaran" :nilai="$statistik['melebihiAnggaran']" keterangan="Realisasi melampaui total RAB" ikon="kubus" :href="route('laporan.halaman')" />
    </div>

    {{-- Grafik --}}
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <section class="kartu overflow-hidden" aria-labelledby="g-pengeluaran">
            <h2 id="g-pengeluaran" class="bg-stat-hijau px-4 py-2 font-sans text-sm font-bold text-white">Grafik Pengeluaran <span class="font-normal opacity-80">· {{ $tahun }}</span></h2>
            <div class="p-3"><x-grafik-bulanan :data="$grafikPengeluaran" jenis="batang" warna="#009f3d" judul="Grafik Pengeluaran" /></div>
        </section>
        <section class="kartu overflow-hidden" aria-labelledby="g-sponsor">
            <h2 id="g-sponsor" class="bg-stat-marun px-4 py-2 font-sans text-sm font-bold text-white">Grafik Pemasukan Dana Sponsor <span class="font-normal opacity-80">· {{ $tahun }}</span></h2>
            <div class="p-3"><x-grafik-bulanan :data="$grafikSponsor" jenis="garis" warna="#df0024" judul="Grafik Pemasukan Dana Sponsor" /></div>
        </section>
    </div>

    {{-- Peringatan --}}
    <div class="mt-4 grid gap-4 md:grid-cols-2">
        <a href="{{ route('rab.daftar', ['status' => 'diajukan']) }}" wire:navigate class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-4 transition hover:bg-red-100">
            <x-ikon nama="peringatan" class="mt-0.5 h-5 w-5 shrink-0 text-stat-merah" />
            <div>
                <p class="text-sm font-bold text-stat-marun">RAB Menunggu Lebih dari {{ $hariRabTertunda }} Hari</p>
                <p class="mt-0.5 text-sm text-ink">Total pengajuan tertunda: {{ $rabTertunda }} · <span class="font-semibold underline">Tinjau sekarang</span></p>
            </div>
        </a>
        <a href="{{ route('reimbursement.daftar', ['status' => 'disetujui']) }}" wire:navigate class="flex items-start gap-3 rounded-lg border border-gold-300 bg-gold-100 p-4 transition hover:brightness-95">
            <x-ikon nama="jam" class="mt-0.5 h-5 w-5 shrink-0 text-gold-700" />
            <div>
                <p class="text-sm font-bold text-gold-700">Reimbursement Siap Dicairkan</p>
                <p class="mt-0.5 text-sm text-ink">Total menunggu pencairan: {{ $menungguPencairan }} · <span class="font-semibold underline">Proses sekarang</span></p>
            </div>
        </a>
    </div>
</div>
