<section class="kartu overflow-hidden" aria-labelledby="judul-akun">
    <div class="flex flex-wrap items-start justify-between gap-3 px-5 py-4">
        <div>
            <h2 id="judul-akun" class="font-display text-lg font-bold">Akun Perkiraan</h2>
            <p class="mt-0.5 max-w-2xl text-sm text-navy-500">Kode akun harus unik.</p>
        </div>
        <button type="button" wire:click="baru" class="btn-gold btn-kecil"><x-ikon nama="tambah" class="h-4 w-4" /> Tambah Akun</button>
    </div>

    @if ($formTerbuka)
        <form wire:submit="simpan" class="border-y border-navy-100 bg-paper-soft px-5 py-4">
            <h3 class="font-display text-base font-bold">{{ $idSunting ? 'Ubah akun perkiraan' : 'Akun perkiraan baru' }}</h3>
            <div class="mt-3 grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="kode-akun" class="label">Kode</label>
                    <input id="kode-akun" type="text" wire:model="kode" class="input" maxlength="20" placeholder="mis. 5-1000" autofocus>
                    @error('kode') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="nama-akun" class="label">Nama akun</label>
                    <input id="nama-akun" type="text" wire:model="nama" class="input" maxlength="120">
                    @error('nama') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="tipe-akun" class="label">Tipe akun</label>
                    <select id="tipe-akun" wire:model="tipe" class="input">
                        @foreach ($pilihanTipe as $t)
                            <option value="{{ $t->value }}">{{ $t->label() }}</option>
                        @endforeach
                    </select>
                    @error('tipe') <p class="galat">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="mt-4 flex justify-end gap-3">
                <button type="button" wire:click="tutup" class="btn-ghost">Batal</button>
                <button type="submit" class="btn-navy" wire:loading.attr="disabled" wire:target="simpan">Simpan</button>
            </div>
        </form>
    @endif

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-navy-100">
            <thead class="bg-navy-50"><tr>
                <th class="th">Kode</th><th class="th">Nama akun</th><th class="th">Tipe</th><th class="th"></th>
            </tr></thead>
            <tbody class="divide-y divide-navy-100">
                @forelse ($akun as $a)
                    <tr wire:key="akun-{{ $a->id_akun }}" class="hover:bg-paper-soft">
                        <td class="td font-mono text-xs font-semibold">{{ $a->kode_akun }}</td>
                        <td class="td font-semibold">{{ $a->nama_akun }}</td>
                        <td class="td"><span class="badge bg-navy-50 text-navy-700 ring-navy-200">{{ $a->tipe->label() }}</span></td>
                        <td class="td whitespace-nowrap text-right">
                            <button type="button" wire:click="sunting({{ $a->id_akun }})" class="btn-ghost btn-kecil">Ubah</button>
                            <button type="button" wire:click="hapus({{ $a->id_akun }})" wire:confirm="Hapus akun ini?" class="btn-bahaya btn-kecil">Hapus</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="td py-10 text-center text-navy-500">Belum ada akun perkiraan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
