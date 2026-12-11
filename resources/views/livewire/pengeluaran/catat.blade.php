@use('App\Support\Format')

<div>
    <div class="mb-6">
        <h1 class="judul-halaman">Catat Pengeluaran</h1>
        <p class="mt-1 text-sm text-navy-500">Catat biaya sesuai RAB yang disetujui.</p>
    </div>

    <form wire:submit="simpan" class="space-y-5">
        <section class="kartu grid gap-4 p-5 sm:grid-cols-2">
            <div>
                <label for="kegiatan" class="label">Kegiatan</label>
                <select id="kegiatan" wire:model.live="idKegiatan" class="input">
                    <option value="">— Pilih kegiatan dengan RAB disetujui —</option>
                    @foreach ($kegiatan as $k)
                        <option value="{{ $k->id_kegiatan }}">{{ $k->nama_kegiatan }}</option>
                    @endforeach
                </select>
                @error('idKegiatan') <p class="galat">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="vendor" class="label">Vendor</label>
                <select id="vendor" wire:model="idVendor" class="input">
                    <option value="">— Pilih vendor —</option>
                    @foreach ($vendor as $v)
                        <option value="{{ $v->id_vendor }}">{{ $v->nama_vendor }}</option>
                    @endforeach
                </select>
                @error('idVendor') <p class="galat">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="tgl" class="label">Tanggal bayar</label>
                <input id="tgl" type="date" wire:model="tglBayar" max="{{ now()->toDateString() }}" class="input">
                @error('tglBayar') <p class="galat">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="deskripsi" class="label">Deskripsi</label>
                <input id="deskripsi" type="text" wire:model="deskripsi" maxlength="255" class="input" placeholder="mis. Cetak materi seminar">
                @error('deskripsi') <p class="galat">{{ $message }}</p> @enderror
            </div>
        </section>

        <section class="kartu overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4">
                <h2 class="font-display text-lg font-bold">Alokasi ke pos RAB</h2>
                <button type="button" wire:click="tambahBaris" class="btn-ghost btn-kecil" @disabled(! $idKegiatan)><x-ikon nama="tambah" class="h-4 w-4" /> Tambah pos</button>
            </div>

            @if (! $idKegiatan)
                <p class="px-5 pb-6 text-sm text-navy-500">Pilih kegiatan terlebih dahulu untuk melihat pos RAB dan sisa anggarannya.</p>
            @else
                <div class="space-y-3 px-5 pb-5">
                    @foreach ($alokasi as $i => $baris)
                        <div wire:key="alokasi-{{ $i }}" class="grid items-start gap-3 sm:grid-cols-[1fr_12rem_auto]">
                            <div>
                                <select wire:model.live="alokasi.{{ $i }}.no_rincian" class="input" aria-label="Pos RAB baris {{ $i + 1 }}">
                                    <option value="">— Pilih pos RAB —</option>
                                    @foreach ($this->pos as $p)
                                        <option value="{{ $p['no_rincian'] }}">{{ $p['label'] }} (sisa kategori {{ Format::rupiah($p['sisa_kategori']) }})</option>
                                    @endforeach
                                </select>
                                @error("alokasi.$i.no_rincian") <p class="galat">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <input type="number" min="0" step="1" wire:model.live.debounce.300ms="alokasi.{{ $i }}.jumlah" class="input" placeholder="Jumlah (Rp)" aria-label="Jumlah baris {{ $i + 1 }}">
                                @error("alokasi.$i.jumlah") <p class="galat">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                @if (count($alokasi) > 1)
                                    <button type="button" wire:click="hapusBaris({{ $i }})" class="rounded-lg p-2 text-red-700 hover:bg-red-50" aria-label="Hapus baris {{ $i + 1 }}"><x-ikon nama="hapus" class="h-4 w-4" /></button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="flex items-center justify-between bg-navy-950 px-5 py-3 text-white">
                <span class="text-sm font-semibold uppercase tracking-wide">Total pengeluaran</span>
                <span class="font-display text-lg font-bold text-gold-300 tabular-nums">{{ Format::rupiah($this->total) }}</span>
            </div>
        </section>

        <div class="flex justify-end">
            <button type="submit" class="btn-gold" wire:loading.attr="disabled" wire:target="simpan">
                <span wire:loading.remove wire:target="simpan">Simpan Pengeluaran</span>
                <span wire:loading wire:target="simpan">Memproses…</span>
            </button>
        </div>
    </form>

    <section class="kartu mt-8 overflow-hidden">
        <h2 class="px-5 py-4 font-display text-lg font-bold">Pengeluaran terbaru saya</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-navy-100">
                <thead class="bg-navy-50"><tr>
                    <th class="th">Tanggal</th><th class="th">Kegiatan / Vendor</th><th class="th text-right">Total</th><th class="th">Invoice</th>
                </tr></thead>
                <tbody class="divide-y divide-navy-100">
                    @forelse ($terbaru as $p)
                        <tr class="hover:bg-paper-soft">
                            <td class="td text-xs text-navy-500">{{ Format::tanggal($p->tgl_bayar) }}</td>
                            <td class="td font-semibold">{{ $p->kegiatan->nama_kegiatan }}<span class="block text-xs font-normal text-navy-500">{{ $p->vendor->nama_vendor }} · {{ $p->deskripsi }}</span></td>
                            <td class="td text-right tabular-nums">{{ Format::rupiah($p->total_pengeluaran) }}</td>
                            <td class="td">
                                @if ($p->invoice && $p->invoice->status_verifikasi === \App\Enums\InvoiceStatus::Valid)
                                    <x-status-badge :status="$p->invoice->status_verifikasi" />
                                @elseif ($p->invoice)
                                    <x-status-badge :status="$p->invoice->status_verifikasi" />
                                    <a href="{{ route('invoice.input', ['pengeluaran' => $p->id_pengeluaran]) }}" class="btn-ghost btn-kecil ml-1">Input ulang</a>
                                @else
                                    <a href="{{ route('invoice.input', ['pengeluaran' => $p->id_pengeluaran]) }}" class="btn-navy btn-kecil"><x-ikon nama="pindai" class="h-4 w-4" /> Input invoice</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="td py-8 text-center text-navy-500">Belum ada pengeluaran yang Anda catat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($terbaru->hasPages())
            <nav class="flex flex-wrap items-center justify-between gap-3 border-t border-navy-100 px-5 py-3" aria-label="Halaman pengeluaran">
                <p class="text-xs text-navy-500">
                    Menampilkan {{ $terbaru->firstItem() }}–{{ $terbaru->lastItem() }} dari {{ $terbaru->total() }} pengeluaran
                </p>
                <div class="flex items-center gap-2">
                    <button type="button" wire:click="previousPage" class="btn-ghost btn-kecil" @disabled($terbaru->onFirstPage())>« Sebelumnya</button>
                    <span class="text-xs font-semibold text-navy-700">Halaman {{ $terbaru->currentPage() }} dari {{ $terbaru->lastPage() }}</span>
                    <button type="button" wire:click="nextPage" class="btn-ghost btn-kecil" @disabled(! $terbaru->hasMorePages())>Berikutnya »</button>
                </div>
            </nav>
        @endif
    </section>
</div>
