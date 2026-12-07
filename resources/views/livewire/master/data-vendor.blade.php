<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="judul-halaman">Vendor</h1>
            <p class="mt-1 text-sm text-navy-500">Kelola daftar vendor.</p>
        </div>
        <button type="button" wire:click="baru" class="btn-gold"><x-ikon nama="tambah" class="h-4 w-4" /> Tambah Vendor</button>
    </div>

    @if ($formTerbuka)
        <form wire:submit="simpan" class="kartu mb-5 p-5">
            <h2 class="font-display text-lg font-bold">{{ $idSunting ? 'Ubah vendor' : 'Vendor baru' }}</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nama" class="label">Nama vendor</label>
                    <input id="nama" type="text" wire:model="nama" class="input" maxlength="150" autofocus>
                    @error('nama') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="alamat" class="label">Alamat <span class="font-normal text-navy-500">(opsional)</span></label>
                    <input id="alamat" type="text" wire:model="alamat" class="input" maxlength="255">
                    @error('alamat') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <div class="flex items-center justify-between">
                        <span class="label">Nomor telepon</span>
                        <button type="button" wire:click="tambahTelepon" class="btn-ghost btn-kecil"><x-ikon nama="tambah" class="h-4 w-4" /> Tambah nomor</button>
                    </div>
                    <div class="space-y-2">
                        @foreach ($telepon as $i => $no)
                            <div wire:key="telp-{{ $i }}" class="flex items-start gap-2">
                                <div class="flex-1 sm:max-w-sm">
                                    <input type="text" wire:model="telepon.{{ $i }}" class="input" maxlength="20" placeholder="mis. 021-5550101" aria-label="Telepon {{ $i + 1 }}">
                                    @error("telepon.$i") <p class="galat">{{ $message }}</p> @enderror
                                </div>
                                @if (count($telepon) > 1)
                                    <button type="button" wire:click="hapusTelepon({{ $i }})" class="rounded-lg p-2 text-red-700 hover:bg-red-50" aria-label="Hapus telepon {{ $i + 1 }}"><x-ikon nama="hapus" class="h-4 w-4" /></button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="mt-5 flex justify-end gap-3">
                <button type="button" wire:click="tutup" class="btn-ghost">Batal</button>
                <button type="submit" class="btn-navy" wire:loading.attr="disabled" wire:target="simpan">Simpan</button>
            </div>
        </form>
    @endif

    <div class="kartu mb-4 p-4">
        <label for="cari" class="label">Cari vendor</label>
        <input id="cari" type="search" wire:model.live.debounce.300ms="cari" class="input sm:max-w-sm" placeholder="Nama vendor…">
    </div>

    <div class="kartu overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-navy-100">
                <thead class="bg-navy-50"><tr>
                    <th class="th">Vendor</th><th class="th">Telepon</th><th class="th text-right">Pengeluaran</th><th class="th"></th>
                </tr></thead>
                <tbody class="divide-y divide-navy-100">
                    @forelse ($daftar as $v)
                        <tr wire:key="vendor-{{ $v->id_vendor }}" class="hover:bg-paper-soft">
                            <td class="td font-semibold">{{ $v->nama_vendor }}@if ($v->alamat)<span class="block text-xs font-normal text-navy-500">{{ $v->alamat }}</span>@endif</td>
                            <td class="td text-sm text-navy-700">{{ $v->telepon->pluck('no_telp')->implode(', ') ?: '—' }}</td>
                            <td class="td text-right tabular-nums">{{ $v->pengeluaran_count }}</td>
                            <td class="td whitespace-nowrap text-right">
                                <button type="button" wire:click="sunting({{ $v->id_vendor }})" class="btn-ghost btn-kecil">Ubah</button>
                                <button type="button" wire:click="hapus({{ $v->id_vendor }})" wire:confirm="Hapus vendor ini?" class="btn-bahaya btn-kecil">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="td py-10 text-center text-navy-500">Tidak ada vendor yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
