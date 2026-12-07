@php
    $pengguna = auth()->user();
    $sebagaiUtama = $pengguna->isUtama() && ! $pengguna->isCabang();
    $peranTampil = $pengguna->isCabang() && $pengguna->isUtama() ? 'Cabang & Utama' : ($pengguna->isUtama() ? 'Utama' : 'Cabang');
    $namaOrganisasi = $sebagaiUtama ? 'Kantor Utama' : 'Kantor Cabang';

    // Format item: [nama rute | null (belum tersedia), label, ikon]. Navigasi berbeda per peran.
    $adaCabang = $pengguna->isCabang();
    $adaUtama = $pengguna->isUtama();

    $bagianDashboard = array_values(array_filter([
        $adaCabang ? ['dasbor.cabang', 'Dashboard', 'dasbor'] : null,
        $adaUtama ? ['dasbor.utama', $adaCabang ? 'Dashboard Utama' : 'Dashboard', 'dasbor'] : null,
    ]));

    $transaksi = array_values(array_filter([
        ['rab.daftar', $adaCabang ? ($adaUtama ? 'Pengajuan / Verifikasi RAB' : 'Pengajuan RAB') : 'Verifikasi RAB', $adaCabang ? 'dokumen' : 'periksa'],
        $adaCabang ? ['pengeluaran.catat', 'Pencatatan Pengeluaran', 'dompet'] : null,
        $adaCabang ? ['invoice.input', 'Invoice', 'pindai'] : null,
        ['reimbursement.daftar', 'Reimbursement', 'uang'],
        $adaUtama ? ['sponsor.halaman', 'Dana Sponsor', 'bangunan'] : null,
    ]));

    // Item boleh memiliki elemen ke-4: parameter query rute (mis. ['tab' => 'akun']).
    $bagian = $sebagaiUtama
        // Utama murni: navigasi verifikasi & keuangan (sesuai rancangan dasbor Utama yang disetujui).
        ? [
            [null, [['dasbor.utama', 'Dashboard', 'dasbor']]],
            ['Verifikasi', [
                ['rab.daftar', 'Verifikasi RAB', 'periksa'],
                ['reimbursement.daftar', 'Verifikasi Reimbursement', 'uang'],
            ]],
            ['Keuangan', [
                ['sponsor.halaman', 'Sponsor & Dana Masuk', 'bangunan'],
                ['laporan.halaman', 'Laporan', 'laporan'],
            ]],
            // Akun Perkiraan kini berada di halaman Laporan (bagian atas), bukan di sidebar.
            ['Pengaturan', [
                ['pengguna.kelola', 'Akun Pengguna', 'orang'],
            ]],
        ]
        : array_values(array_filter([
            [null, $bagianDashboard],
            ['Master Data', [
                ['master.kegiatan', 'Data Kegiatan', 'kalender'],
                ['master.kategori', 'Kategori Anggaran', 'dokumen'],
                ['master.vendor', 'Vendor', 'bangunan'],
            ]],
            ['Transaksi', $transaksi],
            $adaUtama ? ['Keuangan', [
                ['laporan.halaman', 'Laporan Keuangan', 'laporan'],
                ['pengguna.kelola', 'Manajemen Pengguna', 'orang'],
            ]] : null,
        ]));
    $rutePengajuan = ['rab.daftar', 'rab.detail', 'rab.ubah', 'rab.susun'];
    $ruteReimbursement = ['reimbursement.daftar', 'reimbursement.ajukan'];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'SYNTERA' }} — SYNTERA</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-paper"
      x-data="{ buka: window.innerWidth >= 1024, sekarang: new Date() }"
      x-init="setInterval(() => sekarang = new Date(), 30000)">

    {{-- Topbar --}}
    <header class="fixed inset-x-0 top-0 z-40 flex h-14 items-center gap-3 border-b border-[#163f73] bg-[#0b2545] px-3 text-white sm:px-4">
        <div class="pointer-events-none absolute inset-x-0 bottom-0 flex h-[3px]" aria-hidden="true"><span class="flex-1 bg-stat-biru"></span><span class="flex-1 bg-stat-emas"></span><span class="flex-1 bg-white"></span><span class="flex-1 bg-stat-hijau"></span><span class="flex-1 bg-stat-merah"></span></div>
        <button type="button" class="rounded-lg p-2 hover:bg-navy-800" @click="buka = !buka" aria-label="Buka atau tutup menu" :aria-expanded="buka">
            <x-ikon nama="menu" />
        </button>
        <span class="hidden font-display text-lg font-bold sm:block">Manajemen Syntera</span>

        <form method="GET" action="{{ route('rab.daftar') }}" role="search" class="mx-auto hidden min-w-0 max-w-xl flex-1 md:block">
            <label for="cari-global" class="sr-only">Cari kegiatan atau RAB</label>
            <div class="relative">
                <x-ikon nama="cari" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-navy-200" />
                <input id="cari-global" type="search" name="cari" placeholder="Cari kegiatan, RAB, invoice, laporan..."
                       class="w-full rounded-lg border-0 bg-navy-800 py-2 pl-9 pr-3 text-sm text-white placeholder:text-navy-100 focus:ring-2 focus:ring-gold-500">
            </div>
        </form>

        <div class="ml-auto flex items-center gap-1 sm:gap-3">
            <livewire:notifikasi />

            <div class="hidden text-right text-xs leading-tight text-navy-100 lg:block" aria-live="off">
                <p x-text="sekarang.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })">{{ now()->translatedFormat('d M Y') }}</p>
                <p x-text="sekarang.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })">{{ now()->format('H.i') }}</p>
            </div>

            <a href="{{ route('akun.saya') }}" wire:navigate class="flex items-center gap-2 rounded-lg p-1 hover:bg-navy-800" title="Akun Saya">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-gold-500 text-xs font-bold text-ink" aria-hidden="true">
                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::of($pengguna->nama_lengkap)->explode(' ')->take(2)->map(fn ($k) => \Illuminate\Support\Str::substr($k, 0, 1))->implode('')) }}
                </span>
                <div class="hidden text-xs leading-tight sm:block">
                    <p class="font-semibold">{{ $pengguna->nama_lengkap }}</p>
                    <p class="text-gold-300">{{ $peranTampil }}</p>
                </div>
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-lg bg-red-700 px-3 py-1.5 text-sm font-semibold text-white hover:bg-red-800">Keluar</button>
            </form>
        </div>
    </header>

    {{-- Sidebar --}}
    <div x-cloak x-show="buka" class="fixed inset-0 z-30 bg-navy-950/60 lg:hidden" @click="buka = false"></div>
    <aside x-cloak x-show="buka" x-transition:enter="transition duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
           x-transition:leave="transition duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
           class="fixed bottom-0 left-0 top-14 z-30 w-60 overflow-y-auto border-r border-[#163f73] bg-[#0b2545] text-white">
        <div class="m-3 flex items-center gap-3 p-2">
            <div class="min-w-0 flex-1">
                <img src="{{ asset('logo-syntera-transparan.png') }}" alt="SYNTERA" class="mx-auto h-20 w-auto [filter:drop-shadow(0_0_1px_#fff)_drop-shadow(0_0_2px_#fff)_drop-shadow(0_0_7px_rgba(255,255,255,.75))]">
                <p class="mt-2 text-center text-[11px] font-medium uppercase tracking-wider text-navy-100">{{ $namaOrganisasi }}</p>
            </div>
        </div>

        <nav class="px-3 pb-6" aria-label="Navigasi utama">
            @foreach ($bagian as [$judulBagian, $daftarItem])
                @if ($judulBagian)
                    <p class="mb-1 mt-5 px-3 text-[11px] font-semibold uppercase tracking-widest text-navy-200">{{ $judulBagian }}</p>
                @endif

                <ul class="mt-1 space-y-0.5">
                    @foreach ($daftarItem as $item)
                        @php
                            $rute = $item[0];
                            $label = $item[1];
                            $ikon = $item[2];
                            $parameter = $item[3] ?? [];
                        @endphp
                        <li>
                            @if ($rute === null)
                                <span class="flex cursor-not-allowed items-center gap-3 rounded-lg px-3 py-2 text-sm text-navy-200/50" aria-disabled="true" title="Segera tersedia">
                                    <x-ikon :nama="$ikon" class="h-4 w-4" /> {{ $label }}
                                </span>
                            @else
                                @php
                                    $aktif = request()->routeIs($rute)
                                        || ($rute === 'rab.daftar' && request()->routeIs(...$rutePengajuan))
                                        || ($rute === 'reimbursement.daftar' && request()->routeIs('reimbursement.ajukan'));

                                    // Halaman Kategori memiliki dua tab: tautan "Akun Perkiraan" aktif hanya pada tab akun.
                                    if ($rute === 'master.kategori') {
                                        $aktif = request()->routeIs('master.kategori')
                                            && (request()->query('tab') === 'akun') === (($parameter['tab'] ?? null) === 'akun');
                                    }
                                @endphp
                                <a href="{{ route($rute, $parameter) }}" wire:navigate
                                   @class([
                                       'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition',
                                       'bg-navy-800 font-semibold text-white ring-1 ring-gold-500/60' => $aktif,
                                       'text-white hover:bg-navy-800/70' => ! $aktif,
                                   ])
                                   @if ($aktif) aria-current="page" @endif>
                                    <x-ikon :nama="$ikon" :kelas="$aktif ? 'h-4 w-4 text-gold-500' : 'h-4 w-4 text-navy-100'" /> {{ $label }}
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </nav>
    </aside>

    {{-- Konten --}}
    <main class="pt-14 transition-[padding] duration-200" :class="{ 'lg:pl-60': buka }">
        <div class="mx-auto max-w-[88rem] px-4 py-6 sm:px-6 sm:py-7">
            @if (session('galat'))
                <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert">
                    {{ session('galat') }}
                </div>
            @endif

            @if (session('sukses'))
                <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                    {{ session('sukses') }}
                </div>
            @endif

            {{ $slot }}
        </div>
    </main>

    {{-- Toast (dikirim dari Livewire/Alpine lewat event "toast") --}}
    <div x-data="{ daftar: [], tampil(d) { const id = Date.now() + Math.random(); this.daftar.push({ id, ...d }); setTimeout(() => this.daftar = this.daftar.filter(t => t.id !== id), 6000); } }"
         @toast.window="tampil($event.detail)"
         class="pointer-events-none fixed bottom-4 right-4 z-[60] flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2" aria-live="polite">
        <template x-for="t in daftar" :key="t.id">
            <div class="pointer-events-auto rounded-lg border px-4 py-3 text-sm font-medium shadow-kartu"
                 :class="t.tipe === 'galat' ? 'border-red-200 bg-red-50 text-red-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800'"
                 x-text="t.pesan"></div>
        </template>
    </div>

    @livewireScripts
</body>
</html>
