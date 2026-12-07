@use('App\Support\Format')

<div>
    <div class="mb-6">
        <a href="{{ route('rab.daftar') }}" wire:navigate class="text-sm font-semibold text-navy-700 hover:text-gold-700">← Kembali ke daftar RAB</a>
        <h1 class="judul-halaman mt-2">
            @if ($mode === 'baru') Susun RAB Baru
            @elseif ($mode === 'ubah') Ubah Draf RAB
            @else Revisi RAB (Versi {{ $rabDasar->versi + 1 }}) @endif
        </h1>
    </div>

    @if ($mode === 'revisi' && $rabDasar?->catatan_utama)
        <div class="mb-5 rounded-xl border border-gold-300 bg-gold-100 p-4 text-sm">
            <p class="font-semibold text-gold-700">Catatan dari Utama untuk versi {{ $rabDasar->versi }}</p>
            <p class="mt-1 text-ink">{{ $rabDasar->catatan_utama }}</p>
            <p class="mt-2 text-xs text-navy-500">Versi {{ $rabDasar->versi }} tetap tersimpan; revisi ini dibuat sebagai versi baru.</p>
        </div>
    @endif

    <form wire:submit.prevent="simpan(false)" class="space-y-5">
        <section class="kartu p-5">
            <h2 class="font-display text-lg font-bold">Kegiatan</h2>
            @if ($mode === 'baru')
                <div class="mt-3 max-w-xl">
                    <label for="kegiatan" class="label">Pilih kegiatan</label>
                    <select id="kegiatan" wire:model.live="idKegiatan" class="input">
                        <option value="">— Pilih kegiatan —</option>
                        @foreach ($kegiatanTersedia as $k)
                            <option value="{{ $k->id_kegiatan }}">{{ $k->nama_kegiatan }} ({{ Format::tanggal($k->tgl_mulai) }})</option>
                        @endforeach
                    </select>
                    @error('idKegiatan') <p class="galat">{{ $message }}</p> @enderror
                    @if ($kegiatanTersedia->isEmpty())
                        <p class="mt-2 text-xs text-navy-500">Semua kegiatan aktif sudah memiliki RAB. Gunakan revisi untuk membuat versi baru.</p>
                    @endif
                </div>
            @else
                <p class="mt-2 text-sm"><span class="font-semibold">{{ $kegiatanTerpilih?->nama_kegiatan }}</span>
                    <span class="text-navy-500">· {{ Format::tanggal($kegiatanTerpilih?->tgl_mulai) }} – {{ Format::tanggal($kegiatanTerpilih?->tgl_selesai) }}</span></p>
            @endif
        </section>

        <section class="kartu overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4">
                <h2 class="font-display text-lg font-bold">Rincian pos anggaran</h2>
                <button type="button" wire:click="tambahBaris" class="btn-ghost btn-kecil"><x-ikon nama="tambah" class="h-4 w-4" /> Tambah rincian</button>
            </div>

            @error('rincian') <p class="galat px-5 pb-2">{{ $message }}</p> @enderror

            <div class="overflow-x-auto">
                <table class="min-w-[56rem] w-full divide-y divide-navy-100">
                    <thead class="bg-navy-50"><tr>
                        <th class="th w-8">#</th>
                        <th class="th w-48">Kategori</th>
                        <th class="th">Uraian</th>
                        <th class="th w-24">Kuantitas</th>
                        <th class="th w-28">Satuan</th>
                        <th class="th w-40">Harga satuan (Rp)</th>
                        <th class="th w-36 text-right">Subtotal</th>
                        <th class="th w-10"></th>
                    </tr></thead>
                    <tbody class="divide-y divide-navy-100">
                        @foreach ($rincian as $i => $baris)
                            <tr wire:key="baris-{{ $i }}" class="align-top">
                                <td class="td text-navy-500">{{ $i + 1 }}</td>
                                <td class="td">
                                    <select wire:model="rincian.{{ $i }}.id_kategori" class="input" aria-label="Kategori baris {{ $i + 1 }}">
                                        <option value="">— Pilih —</option>
                                        @foreach ($kategori as $kat)
                                            <option value="{{ $kat->id_kategori }}">{{ $kat->nama_kategori }}</option>
                                        @endforeach
                                    </select>
                                    @error("rincian.$i.id_kategori") <p class="galat">{{ $message }}</p> @enderror
                                </td>
                                <td class="td">
                                    <input type="text" wire:model="rincian.{{ $i }}.uraian" class="input" maxlength="200" aria-label="Uraian baris {{ $i + 1 }}">
                                    @error("rincian.$i.uraian") <p class="galat">{{ $message }}</p> @enderror
                                </td>
                                <td class="td">
                                    <input type="number" step="0.01" min="0" wire:model.live.debounce.300ms="rincian.{{ $i }}.kuantitas" class="input" aria-label="Kuantitas baris {{ $i + 1 }}">
                                    @error("rincian.$i.kuantitas") <p class="galat">{{ $message }}</p> @enderror
                                </td>
                                <td class="td">
                                    <input type="text" wire:model="rincian.{{ $i }}.satuan" class="input" maxlength="30" aria-label="Satuan baris {{ $i + 1 }}">
                                    @error("rincian.$i.satuan") <p class="galat">{{ $message }}</p> @enderror
                                </td>
                                <td class="td">
                                    <input type="number" step="1" min="0" wire:model.live.debounce.300ms="rincian.{{ $i }}.harga_satuan" class="input" aria-label="Harga satuan baris {{ $i + 1 }}">
                                    @error("rincian.$i.harga_satuan") <p class="galat">{{ $message }}</p> @enderror
                                </td>
                                <td class="td text-right font-semibold tabular-nums">
                                    {{ Format::rupiah((float) ($baris['kuantitas'] ?: 0) * (float) ($baris['harga_satuan'] ?: 0)) }}
                                </td>
                                <td class="td">
                                    @if (count($rincian) > 1)
                                        <button type="button" wire:click="hapusBaris({{ $i }})" class="rounded-lg p-2 text-red-700 hover:bg-red-50" aria-label="Hapus baris {{ $i + 1 }}">
                                            <x-ikon nama="hapus" class="h-4 w-4" />
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-navy-950 text-white">
                            <td colspan="6" class="px-4 py-3 text-right text-sm font-semibold uppercase tracking-wide">Total RAB</td>
                            <td class="px-4 py-3 text-right font-display text-lg font-bold text-gold-300 tabular-nums">{{ Format::rupiah($this->total) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <a href="{{ route('rab.daftar') }}" wire:navigate class="btn-ghost">Batal</a>
            <button type="submit" class="btn-ghost" wire:loading.attr="disabled" wire:target="simpan">
                {{ $mode === 'revisi' ? 'Simpan Versi Baru (Draf)' : 'Simpan Draf' }}
            </button>
            <button type="button" wire:click="simpan(true)" class="btn-gold" wire:loading.attr="disabled" wire:target="simpan">
                <span wire:loading.remove wire:target="simpan">Simpan &amp; Ajukan ke Utama</span>
                <span wire:loading wire:target="simpan">Memproses…</span>
            </button>
        </div>
    </form>
</div>
