@use('App\Support\Format')

<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="judul-halaman">Data Kegiatan</h1>
            <p class="mt-1 text-sm text-navy-500">Kelola daftar kegiatan.</p>
        </div>
        <button type="button" wire:click="baru" class="btn-gold"><x-ikon nama="tambah" class="h-4 w-4" /> Tambah Kegiatan</button>
    </div>

    @if ($formTerbuka)
        <form wire:submit="simpan" class="kartu mb-5 p-5">
            <h2 class="font-display text-lg font-bold">{{ $idSunting ? 'Ubah kegiatan' : 'Kegiatan baru' }}</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <label for="nama" class="label">Nama kegiatan</label>
                    <input id="nama" type="text" wire:model="nama" class="input" maxlength="150" autofocus>
                    @error('nama') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="tahun" class="label">Tahun</label>
                    <input id="tahun" type="number" wire:model="tahun" class="input" min="2000" max="2100">
                    @error('tahun') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="mulai" class="label">Tanggal mulai</label>
                    <input id="mulai" type="date" wire:model="mulai" class="input">
                    @error('mulai') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="selesai" class="label">Tanggal selesai</label>
                    <input id="selesai" type="date" wire:model="selesai" class="input">
                    @error('selesai') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="status-form" class="label">Status</label>
                    <select id="status-form" wire:model="statusForm" class="input">
                        @foreach ($pilihanStatus as $s)
                            <option value="{{ $s->value }}">{{ $s->label() }}</option>
                        @endforeach
                    </select>
                    @error('statusForm') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="deskripsi" class="label">Deskripsi <span class="font-normal text-navy-500">(opsional)</span></label>
                    <textarea id="deskripsi" wire:model="deskripsi" rows="2" class="input" maxlength="2000"></textarea>
                    @error('deskripsi') <p class="galat">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="mt-5 flex justify-end gap-3">
                <button type="button" wire:click="tutup" class="btn-ghost">Batal</button>
                <button type="submit" class="btn-navy" wire:loading.attr="disabled" wire:target="simpan">Simpan</button>
            </div>
        </form>
    @endif

    <div class="kartu mb-4 grid gap-3 p-4 sm:grid-cols-2">
        <div>
            <label for="cari" class="label">Cari kegiatan</label>
            <input id="cari" type="search" wire:model.live.debounce.300ms="cari" class="input" placeholder="Nama kegiatan…">
        </div>
        <div>
            <label for="status" class="label">Status</label>
            <select id="status" wire:model.live="status" class="input">
                <option value="">Semua status</option>
                @foreach ($pilihanStatus as $s)
                    <option value="{{ $s->value }}">{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="kartu overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-navy-100">
                <thead class="bg-navy-50"><tr>
                    <th class="th">Kegiatan</th><th class="th">Periode</th><th class="th">Status</th><th class="th text-right">RAB</th><th class="th text-right">Pengeluaran</th>
                </tr></thead>
                <tbody class="divide-y divide-navy-100">
                    @forelse ($daftar as $k)
                        <tr wire:key="kegiatan-{{ $k->id_kegiatan }}" class="hover:bg-paper-soft">
                            <td class="td font-semibold">{{ $k->nama_kegiatan }}<span class="block text-xs font-normal text-navy-500">Tahun {{ $k->tahun }}</span></td>
                            <td class="td text-sm">{{ Format::tanggal($k->tgl_mulai) }} – {{ Format::tanggal($k->tgl_selesai) }}</td>
                            <td class="td">
                                @if (in_array($k->status, [\App\Enums\KegiatanStatus::Selesai, \App\Enums\KegiatanStatus::Dibatalkan], true))
                                    {{-- Selesai dan Dibatalkan berstatus akhir: tampil sebagai badge, bukan dropdown. --}}
                                    <x-status-badge :status="$k->status" />
                                @else
                                    <select wire:key="status-{{ $k->id_kegiatan }}-{{ $k->status->value }}"
                                            aria-label="Status kegiatan {{ $k->nama_kegiatan }}"
                                            x-on:change="if ($event.target.value === 'dibatalkan' && ! confirm('Batalkan kegiatan ini? RAB yang belum disetujui akan dihentikan dan tidak bisa direvisi. Pembatalan tidak dapat dikembalikan.')) { $event.target.value = '{{ $k->status->value }}'; return; } $wire.ubahStatus({{ $k->id_kegiatan }}, $event.target.value)"
                                            @class([
                                                'cursor-pointer rounded-full border-0 py-1 pl-3 pr-8 text-xs font-semibold ring-1 ring-inset focus:ring-2',
                                                'bg-slate-100 text-slate-600 ring-slate-200' => $k->status === \App\Enums\KegiatanStatus::Direncanakan,
                                                'bg-navy-50 text-navy-700 ring-navy-200' => $k->status === \App\Enums\KegiatanStatus::Berjalan,
                                                'bg-emerald-50 text-emerald-700 ring-emerald-200' => $k->status === \App\Enums\KegiatanStatus::Selesai,
                                            ])>
                                        @foreach ($pilihanStatus as $s)
                                            <option value="{{ $s->value }}" @selected($k->status === $s)>{{ $s->label() }}</option>
                                        @endforeach
                                    </select>
                                @endif
                            </td>
                            <td class="td text-right tabular-nums">{{ $k->pengajuan_rab_count }} versi
                                @if ($k->status === \App\Enums\KegiatanStatus::Dibatalkan && $k->pengajuan_rab_count > 0)
                                    <span class="block text-xs font-normal text-red-700">dihentikan</span>
                                @endif
                            </td>
                            <td class="td text-right tabular-nums">{{ $k->pengeluaran_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="td py-10 text-center text-navy-500">Tidak ada kegiatan yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
