@use('App\Support\Format')

<div>
    <div class="mb-6">
        <h1 class="judul-halaman">Laporan Keuangan</h1>
        <p class="mt-1 text-sm text-navy-500">Pilih jenis dan periode laporan.</p>
    </div>

    {{-- Akun perkiraan: tampil sebelum jenis laporan, menghilang setelah laporan disusun. --}}
    @if ($akunTerlihat)
        <div class="mb-5">
            <livewire:master.daftar-akun />
        </div>
    @else
        <div class="mb-5">
            <button type="button" wire:click="tampilkanAkun" class="btn-ghost btn-kecil">Tampilkan Akun Perkiraan</button>
        </div>
    @endif

    <form wire:submit="susun" class="kartu p-5">
        <fieldset>
            <legend class="label">Jenis laporan</legend>
            <div class="mt-1 grid gap-3 sm:grid-cols-3">
                @foreach ($judulLaporan as $nilai => $nama)
                    <label @class([
                        'flex cursor-pointer items-start gap-3 rounded-lg border p-3 text-sm transition',
                        'border-gold-500 bg-gold-100 ring-1 ring-gold-500' => $jenis === $nilai,
                        'border-navy-100 bg-white hover:bg-paper-soft' => $jenis !== $nilai,
                    ])>
                        <input type="radio" wire:model.live="jenis" value="{{ $nilai }}" class="mt-0.5 border-navy-200 text-gold-500 focus:ring-gold-500">
                        <span class="font-semibold">{{ str_replace('Laporan ', '', $nama) }}</span>
                    </label>
                @endforeach
            </div>
            @error('jenis') <p class="galat">{{ $message }}</p> @enderror
        </fieldset>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @if ($jenis !== 'realisasi_anggaran')
                <div>
                    <label for="dari" class="label">Dari tanggal</label>
                    <input id="dari" type="date" wire:model="dari" class="input">
                    @error('dari') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="sampai" class="label">Sampai tanggal</label>
                    <input id="sampai" type="date" wire:model="sampai" class="input">
                    @error('sampai') <p class="galat">{{ $message }}</p> @enderror
                </div>
            @endif
            <div>
                <label for="kegiatan" class="label">Kegiatan</label>
                <select id="kegiatan" wire:model="idKegiatan" class="input">
                    <option value="">Semua kegiatan</option>
                    @foreach ($kegiatan as $k)
                        <option value="{{ $k->id_kegiatan }}">{{ $k->nama_kegiatan }}</option>
                    @endforeach
                </select>
                @error('idKegiatan') <p class="galat">{{ $message }}</p> @enderror
            </div>
            <div class="flex items-end">
                <button type="submit" class="btn-gold w-full" wire:loading.attr="disabled" wire:target="susun" @disabled($berjalan)>
                    <x-ikon nama="dokumen" class="h-4 w-4" /> Susun Laporan
                </button>
            </div>
        </div>
    </form>

    @if ($infoStatus)
        <div @if ($berjalan) wire:poll.2s @endif class="mt-5">
            @if ($berjalan)
                <div class="kartu flex items-center gap-3 p-5" role="status">
                    <span class="h-5 w-5 animate-spin rounded-full border-2 border-navy-200 border-t-gold-500"></span>
                    <div>
                        <p class="text-sm font-semibold">Laporan sedang disusun…</p>
                        @if ($terlambat)
                            <p class="mt-0.5 text-xs text-gold-700">Belum diproses? Pastikan antrean berjalan: <code class="rounded bg-navy-50 px-1">php artisan queue:work</code> (atau <code class="rounded bg-navy-50 px-1">composer run dev</code>).</p>
                        @endif
                    </div>
                </div>
            @elseif (($infoStatus['status'] ?? null) === 'gagal')
                <div class="rounded-xl border border-red-200 bg-red-50 p-5 text-sm text-red-800" role="alert">
                    <p class="font-semibold">Laporan gagal disusun.</p>
                    <p class="mt-1">{{ $infoStatus['galat'] ?? 'Terjadi kesalahan.' }}</p>
                </div>
            @elseif ($laporan)
                <section class="kartu overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-navy-100 bg-navy-50 px-5 py-3">
                        <div>
                            <h2 class="font-display text-lg font-bold">{{ $judulLaporan[$laporan['jenis']] }}</h2>
                            <p class="text-xs text-navy-500">
                                @isset($laporan['periode'])
                                    {{ \Carbon\Carbon::parse($laporan['periode']['dari'])->translatedFormat('d M Y') }} – {{ \Carbon\Carbon::parse($laporan['periode']['sampai'])->translatedFormat('d M Y') }}
                                @else
                                    Posisi per {{ now()->translatedFormat('d M Y') }}
                                @endisset
                            </p>
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ route('laporan.unduh', [$token, 'xlsx']) }}" class="btn-ghost btn-kecil"><x-ikon nama="unggah" class="h-4 w-4" /> Excel</a>
                            <a href="{{ route('laporan.unduh', [$token, 'pdf']) }}" class="btn-navy btn-kecil"><x-ikon nama="unggah" class="h-4 w-4" /> PDF</a>
                        </div>
                    </div>
                    <div class="laporan-isi overflow-x-auto p-5">
                        @include('laporan.isi.'.str_replace('_', '-', $laporan['jenis']), ['hasil' => $laporan])
                    </div>
                </section>
            @endif
        </div>
    @endif
</div>
