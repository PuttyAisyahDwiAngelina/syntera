@use('App\Support\Format')

<div>
    <div class="mb-6">
        <a href="{{ route('rab.daftar') }}" wire:navigate class="text-sm font-semibold text-navy-700 hover:text-gold-700">← Kembali ke daftar RAB</a>
        <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="judul-halaman">{{ $rab->kegiatan->nama_kegiatan }}</h1>
                <x-status-badge :status="$rab->status_tampil" class="text-sm" />
            </div>
            <div class="flex gap-2">
                @can('revisi', $rab)
                    <a href="{{ route('rab.ubah', $rab) }}" wire:navigate class="btn-gold">Revisi RAB Ini</a>
                @endcan
                @can('ubah', $rab)
                    <a href="{{ route('rab.ubah', $rab) }}" wire:navigate class="btn-navy">Ubah Draf</a>
                @endcan
            </div>
        </div>
        <p class="mt-1 text-sm text-navy-500">
            Versi {{ $rab->versi }} · diajukan oleh {{ $rab->pengaju->nama_lengkap }}
            @if ($rab->tgl_diajukan) · {{ Format::tanggal($rab->tgl_diajukan, 'd M Y H:i') }} @endif
        </p>
    </div>

    @if ($rab->kegiatanDibatalkan())
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
            <p class="font-semibold">Kegiatan ini dibatalkan</p>
            <p class="mt-0.5">RAB dihentikan: tidak dapat direvisi, diajukan, atau diputuskan. Data tetap tersimpan sebagai arsip.</p>
        </div>
    @endif

    {{-- Baris atas: Catatan dari Utama, Riwayat Versi, Keputusan Utama --}}
    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @if ($rab->catatan_utama)
            <section class="kartu border-gold-300 bg-gold-100 p-5">
                <h2 class="font-display text-lg font-bold text-gold-700">Catatan dari Utama</h2>
                <p class="mt-1 text-sm">{{ $rab->catatan_utama }}</p>
                @if ($rab->penyetuju)
                    <p class="mt-2 text-xs text-navy-500">{{ $rab->penyetuju->nama_lengkap }} · {{ Format::tanggal($rab->tgl_keputusan, 'd M Y H:i') }}</p>
                @endif
            </section>
        @endif

        <section class="kartu p-5">
            <h2 class="font-display text-lg font-bold">Riwayat Versi</h2>
            <ol class="mt-3 space-y-2">
                @foreach ($riwayat as $versi)
                    <li>
                        <a href="{{ route('rab.detail', $versi) }}" wire:navigate
                           @class([
                               'flex items-center justify-between rounded-lg border px-3 py-2 text-sm transition',
                               'border-gold-500 bg-gold-100' => $versi->id_rab === $rab->id_rab,
                               'border-navy-100 hover:bg-paper-soft' => $versi->id_rab !== $rab->id_rab,
                           ])>
                            <span class="font-semibold">Versi {{ $versi->versi }}</span>
                            <x-status-badge :status="$versi->status_tampil" />
                        </a>
                    </li>
                @endforeach
            </ol>
        </section>

        @if ($rab->status === \App\Enums\RabStatus::Diajukan && auth()->user()->isUtama())
            <section class="kartu p-5">
                <h2 class="font-display text-lg font-bold">Keputusan Utama</h2>

                @if ($dapatMemutuskan)
                    <div class="mt-3">
                        <label for="catatan" class="label">Catatan <span class="font-normal text-navy-500">(wajib untuk revisi)</span></label>
                        <textarea id="catatan" wire:model="catatan" rows="3" class="input" maxlength="1000" placeholder="Saran perbaikan untuk Cabang…"></textarea>
                        @error('catatan') <p class="galat">{{ $message }}</p> @enderror
                    </div>
                    <div class="mt-4 grid gap-2 sm:grid-cols-2 md:grid-cols-1 xl:grid-cols-2">
                        <button type="button" wire:click="putuskan('setujui')" wire:confirm="Setujui RAB ini? RAB yang disetujui terkunci dan tidak dapat diubah." class="btn-navy" wire:loading.attr="disabled" wire:target="putuskan">
                            <x-ikon nama="centang" class="h-4 w-4" /> Setujui
                        </button>
                        <button type="button" wire:click="putuskan('kembalikan')" class="btn-gold" wire:loading.attr="disabled" wire:target="putuskan">Revisi</button>
                    </div>
                @else
                    <div class="mt-3 rounded-lg border border-gold-300 bg-gold-100 p-3 text-sm text-ink" role="alert">
                        <p class="font-semibold text-gold-700">Anda tidak dapat memutuskan RAB ini</p>
                        <p class="mt-1">{{ $alasanTidakBisa }}</p>
                    </div>
                @endif
            </section>
        @endif
    </div>

    {{-- Rincian pos anggaran: selebar halaman agar semua kolom terlihat --}}
    <section class="kartu mt-5 overflow-hidden">
        <h2 class="px-5 py-4 font-display text-lg font-bold">Rincian Pos Anggaran</h2>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[44rem] divide-y divide-navy-100">
                <thead class="bg-navy-50"><tr>
                    <th class="th w-12">#</th>
                    <th class="th">Kategori</th>
                    <th class="th">Uraian</th>
                    <th class="th text-right">Kuantitas</th>
                    <th class="th text-right">Harga Satuan</th>
                    <th class="th text-right">Subtotal</th>
                </tr></thead>
                <tbody class="divide-y divide-navy-100">
                    @foreach ($rab->rincian as $r)
                        <tr class="hover:bg-paper-soft">
                            <td class="td text-navy-500">{{ $r->no_rincian }}</td>
                            <td class="td">{{ $r->kategori->nama_kategori }}</td>
                            <td class="td">{{ $r->uraian }}</td>
                            <td class="td whitespace-nowrap text-right tabular-nums">{{ rtrim(rtrim(number_format((float) $r->kuantitas, 2, ',', '.'), '0'), ',') }} {{ $r->satuan }}</td>
                            <td class="td whitespace-nowrap text-right tabular-nums">{{ Format::rupiah($r->harga_satuan) }}</td>
                            <td class="td whitespace-nowrap text-right font-semibold tabular-nums">{{ Format::rupiah($r->subtotal) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-navy-950 text-white">
                        <td colspan="5" class="px-4 py-3 text-right text-sm font-semibold uppercase tracking-wide">Total RAB</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-display text-lg font-bold text-gold-300 tabular-nums">{{ Format::rupiah($total) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
</div>
