<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="judul-halaman">Kategori Anggaran</h1>
            <p class="mt-1 max-w-3xl text-sm text-navy-500">Kelola kategori pos biaya.</p>
        </div>
        @if ($tab === 'kategori')
            <button type="button" wire:click="baru" class="btn-gold"><x-ikon nama="tambah" class="h-4 w-4" /> Tambah Kategori</button>
        @endif
    </div>

    <div class="mb-4 inline-flex rounded-lg border border-navy-200 bg-white p-1" role="tablist">
        <button type="button" role="tab" wire:click="pilihTab('kategori')" aria-selected="{{ $tab === 'kategori' ? 'true' : 'false' }}"
                @class(['rounded-md px-4 py-1.5 text-sm font-semibold transition', 'bg-navy-800 text-white' => $tab === 'kategori', 'text-navy-700 hover:bg-navy-50' => $tab !== 'kategori'])>Kategori Anggaran</button>
        <button type="button" role="tab" wire:click="pilihTab('akun')" aria-selected="{{ $tab === 'akun' ? 'true' : 'false' }}"
                @class(['rounded-md px-4 py-1.5 text-sm font-semibold transition', 'bg-navy-800 text-white' => $tab === 'akun', 'text-navy-700 hover:bg-navy-50' => $tab !== 'akun'])>Akun Perkiraan</button>
    </div>

    @if ($tab === 'akun')
        <livewire:master.daftar-akun />
    @else
        @if ($formTerbuka)
            <form wire:submit="simpan" class="kartu mb-5 p-5">
                <h2 class="font-display text-lg font-bold">{{ $idSunting ? 'Ubah kategori anggaran' : 'Tambah kategori anggaran' }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="kode" class="label">Kode</label>
                        <input id="kode" type="text" wire:model="kode" class="input" maxlength="20" autofocus placeholder="mis. KON">
                        @error('kode') <p class="galat">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nama" class="label">Nama</label>
                        <input id="nama" type="text" wire:model="nama" class="input" maxlength="120">
                        @error('nama') <p class="galat">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="akun" class="label">Akun beban</label>
                        <select id="akun" wire:model="idAkun" class="input">
                            <option value="">— Pilih akun —</option>
                            @foreach ($akunBeban as $a)
                                <option value="{{ $a->id_akun }}">{{ $a->kode_akun }} — {{ $a->nama_akun }}</option>
                            @endforeach
                        </select>
                        @error('idAkun') <p class="galat">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="mt-5 flex justify-end gap-3">
                    <button type="button" wire:click="tutup" class="btn-ghost">Batal</button>
                    <button type="submit" class="btn-navy" wire:loading.attr="disabled" wire:target="simpan">Simpan</button>
                </div>
            </form>
        @endif

        <div class="kartu overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-navy-100">
                    <thead class="bg-navy-50"><tr>
                        <th class="th">Kode</th><th class="th">Kategori</th><th class="th">Akun beban</th><th class="th"></th>
                    </tr></thead>
                    <tbody class="divide-y divide-navy-100">
                        @forelse ($kategori as $k)
                            <tr wire:key="kat-{{ $k->id_kategori }}" class="hover:bg-paper-soft">
                                <td class="td font-mono text-xs font-semibold">{{ $k->kode_kategori }}</td>
                                <td class="td font-semibold">{{ $k->nama_kategori }}</td>
                                <td class="td text-navy-700">{{ $k->akun->kode_akun }} — {{ $k->akun->nama_akun }}</td>
                                <td class="td whitespace-nowrap text-right">
                                    <button type="button" wire:click="sunting({{ $k->id_kategori }})" class="btn-ghost btn-kecil">Ubah</button>
                                    <button type="button" wire:click="hapus({{ $k->id_kategori }})" wire:confirm="Hapus kategori ini?" class="btn-bahaya btn-kecil">Hapus</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="td py-10 text-center text-navy-500">Belum ada kategori anggaran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
