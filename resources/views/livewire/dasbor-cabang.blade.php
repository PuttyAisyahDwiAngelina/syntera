@use('App\Support\Format')

<div>
    <h1 class="judul-halaman mb-4">Dashboard Kegiatan</h1>

    {{-- Kartu statistik --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-kartu-ringkasan nada="biru" judul="Total Kegiatan Aktif" :nilai="$statistik['kegiatanAktif']" keterangan="Direncanakan dan berjalan" ikon="kalender" :href="route('master.kegiatan')" />
        <x-kartu-ringkasan nada="langit" judul="Total Vendor Tercatat" :nilai="$statistik['vendor']" keterangan="Penyedia barang dan jasa" ikon="bangunan" :href="route('master.vendor')" />
        <x-kartu-ringkasan nada="hijau" judul="Reimbursement Dicairkan" :nilai="Format::rupiah($statistik['reimbursementDicairkan'], true)" keterangan="Total yang sudah dibayarkan" ikon="uang" :href="route('reimbursement.daftar', ['status' => 'dicairkan'])" />
        <x-kartu-ringkasan nada="marun" judul="Pengeluaran Bulan Ini" :nilai="Format::rupiah($statistik['pengeluaranBulanIni'], true)" :keterangan="now()->translatedFormat('F Y')" ikon="dompet" :href="route('pengeluaran.catat')" />

        <x-kartu-ringkasan nada="oranye" judul="Invoice Belum Diverifikasi" :nilai="$statistik['invoiceBelumDiverifikasi']" keterangan="Perlu dilengkapi" ikon="jam" :href="route('invoice.input')" />
        <x-kartu-ringkasan nada="merah" judul="RAB Perlu Revisi" :nilai="$statistik['rabPerluRevisi']" keterangan="Dikembalikan oleh Utama" ikon="peringatan" :href="route('rab.daftar', ['status' => 'perlu_revisi'])" />
        <x-kartu-ringkasan nada="emas" judul="Reimbursement Menunggu" :nilai="$statistik['reimbursementMenunggu']" keterangan="Diajukan atau disetujui" ikon="kotak" :href="route('reimbursement.daftar')" />
        <x-kartu-ringkasan nada="ungu" judul="Sisa Anggaran Menipis" :nilai="Format::rupiah($statistik['sisaMenipis'], true)" keterangan="Sisa 20% atau kurang dari RAB" ikon="kubus" />
    </div>

    {{-- Grafik --}}
    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <section class="kartu overflow-hidden" aria-labelledby="g-pengeluaran">
            <h2 id="g-pengeluaran" class="bg-stat-hijau px-4 py-2 font-sans text-sm font-bold text-white">Grafik Pengeluaran <span class="font-normal opacity-80">· {{ $tahun }}</span></h2>
            <div class="p-3"><x-grafik-bulanan :data="$grafikPengeluaran" jenis="batang" warna="#009f3d" judul="Grafik Pengeluaran" /></div>
        </section>
        <section class="kartu overflow-hidden" aria-labelledby="g-reimbursement">
            <h2 id="g-reimbursement" class="bg-stat-marun px-4 py-2 font-sans text-sm font-bold text-white">Grafik Reimbursement <span class="font-normal opacity-80">· {{ $tahun }}</span></h2>
            <div class="p-3"><x-grafik-bulanan :data="$grafikReimbursement" jenis="garis" warna="#df0024" judul="Grafik Reimbursement" /></div>
        </section>
    </div>

    {{-- Kegiatan aktif & mendatang --}}
    <section class="kartu mt-4 overflow-hidden" aria-labelledby="kegiatan-aktif">
        <div class="flex items-center justify-between bg-stat-biru px-4 py-2 text-white">
            <h2 id="kegiatan-aktif" class="font-sans text-sm font-bold">Kegiatan Aktif &amp; Mendatang</h2>
            <span class="text-xs font-semibold">{{ $kalender['judul'] }}</span>
        </div>

        <div class="grid gap-5 p-4 lg:grid-cols-[18rem_1fr]">
            {{-- Kalender --}}
            <div>
                <table class="w-full text-center text-xs" aria-label="Kalender {{ $kalender['judul'] }}">
                    <thead>
                        <tr class="text-navy-500">
                            @foreach (['M', 'S', 'S', 'R', 'K', 'J', 'S'] as $i => $h)
                                <th scope="col" class="pb-2 font-semibold" abbr="{{ ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][$i] }}">{{ $h }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kalender['minggu'] as $minggu)
                            <tr>
                                @foreach ($minggu as $sel)
                                    <td class="p-0.5">
                                        @if ($sel)
                                            <span @class([
                                                'mx-auto flex h-8 w-8 items-center justify-center rounded-md text-xs',
                                                'bg-navy-950 font-bold text-white' => $sel['hariIni'],
                                                'border border-gold-500 bg-gold-100 font-semibold text-gold-700' => ! $sel['hariIni'] && $sel['adaKegiatan'],
                                                'text-navy-800' => ! $sel['hariIni'] && ! $sel['adaKegiatan'],
                                            ]) @if ($sel['hariIni']) aria-current="date" @endif>{{ $sel['hari'] }}</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="mt-3 flex items-center gap-4 text-[11px] text-navy-500">
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-navy-950"></span> Hari ini</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm border border-gold-500 bg-gold-100"></span> Ada kegiatan</span>
                </p>
            </div>

            {{-- Daftar kegiatan --}}
            <div class="space-y-2">
                @forelse ($daftarKegiatan as $k)
                    <article @class([
                        'flex items-center gap-3 rounded-lg border p-3',
                        'border-emerald-200 bg-emerald-50' => $k['berlangsung'],
                        'border-navy-100 bg-white' => ! $k['berlangsung'],
                    ])>
                        <div @class([
                            'flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-lg text-white',
                            'bg-stat-hijau' => $k['berlangsung'],
                            'bg-stat-emas !text-ink' => ! $k['berlangsung'] && $k['dekat'],
                            'bg-stat-biru' => ! $k['berlangsung'] && ! $k['dekat'],
                        ])>
                            <span class="text-base font-bold leading-none">{{ $k['tanggalLencana']->format('d') }}</span>
                            <span class="text-[10px] font-semibold uppercase leading-tight">{{ $k['tanggalLencana']->translatedFormat('M') }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold">{{ $k['nama'] }}</p>
                            <p class="truncate text-xs text-navy-500">{{ $k['rentang'] }}@if ($k['infoRab']) · {{ $k['infoRab'] }}@endif</p>
                        </div>
                        <span @class([
                            'shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold',
                            'text-emerald-700' => $k['berlangsung'],
                            'bg-gold-100 text-gold-700 ring-1 ring-inset ring-gold-300' => ! $k['berlangsung'] && $k['dekat'],
                            'bg-navy-50 text-navy-700 ring-1 ring-inset ring-navy-200' => ! $k['berlangsung'] && ! $k['dekat'],
                        ])>{{ $k['penanda'] }}</span>
                    </article>
                @empty
                    <p class="rounded-lg border border-dashed border-navy-200 p-6 text-center text-sm text-navy-500">Belum ada kegiatan aktif atau mendatang.</p>
                @endforelse

                <p class="pt-1 text-right"><a href="{{ route('rab.daftar') }}" wire:navigate class="text-xs font-semibold text-navy-700 hover:text-gold-700">Lihat semua RAB →</a></p>
            </div>
        </div>
    </section>

    {{-- Peringatan --}}
    <div class="mt-4 grid gap-4 md:grid-cols-2">
        <a href="{{ route('rab.daftar') }}" wire:navigate class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-4 transition hover:bg-red-100">
            <x-ikon nama="peringatan" class="mt-0.5 h-5 w-5 shrink-0 text-stat-merah" />
            <div>
                <p class="text-sm font-bold text-stat-marun">Monitoring RAB Mendekati Tenggat</p>
                <p class="mt-0.5 text-sm text-ink">{{ $mendekatiTenggat }} RAB belum disetujui, kegiatan mulai ≤ {{ $hariTenggat }} hari · <span class="font-semibold underline">Lihat RAB</span></p>
            </div>
        </a>
        <a href="{{ route('reimbursement.daftar') }}" wire:navigate class="flex items-start gap-3 rounded-lg border border-gold-300 bg-gold-100 p-4 transition hover:brightness-95">
            <x-ikon nama="jam" class="mt-0.5 h-5 w-5 shrink-0 text-gold-700" />
            <div>
                <p class="text-sm font-bold text-gold-700">Reimbursement Menunggu Lama</p>
                <p class="mt-0.5 text-sm text-ink">{{ $menungguLama }} pengajuan lebih dari {{ $hariMenungguLama }} hari · <span class="font-semibold underline">Lihat status</span></p>
            </div>
        </a>
    </div>
</div>
