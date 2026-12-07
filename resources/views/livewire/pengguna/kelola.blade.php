<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="judul-halaman">Manajemen Pengguna</h1>
            <p class="mt-1 text-sm text-navy-500">Kelola akun dan peran pengguna.</p>
        </div>
        <button type="button" wire:click="baru" class="btn-gold"><x-ikon nama="tambah" class="h-4 w-4" /> Tambah Pengguna</button>
    </div>

    @if ($formTerbuka)
        <form wire:submit="simpan" class="kartu mb-5 p-5">
            <h2 class="font-display text-lg font-bold">{{ $idSunting ? 'Ubah akun' : 'Akun baru' }}</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nama" class="label">Nama lengkap</label>
                    <input id="nama" type="text" wire:model="namaLengkap" class="input" maxlength="120" autofocus>
                    @error('namaLengkap') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" type="email" wire:model="email" class="input" autocomplete="off">
                    @error('email') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="peran" class="label">Peran</label>
                    <select id="peran" wire:model="peran" class="input">
                        @foreach ($pilihanPeran as $p)
                            <option value="{{ $p->value }}">{{ $p->value }} — {{ $p->label() }}</option>
                        @endforeach
                    </select>
                    @error('peran') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div></div>
                <div>
                    <label for="password" class="label">Kata sandi {{ $idSunting ? '(kosongkan bila tidak diubah)' : '' }}</label>
                    <input id="password" type="password" wire:model="password" class="input" autocomplete="new-password">
                    <p class="mt-1 text-xs text-navy-500">Minimal 10 karakter, huruf besar dan kecil, serta angka.</p>
                    @error('password') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="label">Ulangi kata sandi</label>
                    <input id="password_confirmation" type="password" wire:model="password_confirmation" class="input" autocomplete="new-password">
                </div>
            </div>
            <div class="mt-5 flex justify-end gap-3">
                <button type="button" wire:click="tutup" class="btn-ghost">Batal</button>
                <button type="submit" class="btn-navy" wire:loading.attr="disabled" wire:target="simpan">Simpan</button>
            </div>
        </form>
    @endif

    <div class="kartu mb-4 p-4">
        <label for="cari" class="label">Cari pengguna</label>
        <input id="cari" type="search" wire:model.live.debounce.300ms="cari" class="input sm:max-w-sm" placeholder="Nama atau email…">
    </div>

    <div class="kartu overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-navy-100">
                <thead class="bg-navy-50"><tr>
                    <th class="th">Nama</th><th class="th">Email</th><th class="th">Peran</th><th class="th">Status</th><th class="th"></th>
                </tr></thead>
                <tbody class="divide-y divide-navy-100">
                    @forelse ($daftar as $u)
                        <tr wire:key="user-{{ $u->id_user }}" class="hover:bg-paper-soft">
                            <td class="td font-semibold">{{ $u->nama_lengkap }}@if ($u->id_user === auth()->id()) <span class="ml-1 text-xs font-normal text-navy-500">(Anda)</span>@endif</td>
                            <td class="td text-navy-700">{{ $u->email }}</td>
                            <td class="td"><span class="badge bg-navy-50 text-navy-700 ring-navy-200">{{ $u->getRoleNames()->first() ?? '—' }}</span></td>
                            <td class="td">
                                @if ($u->menunggu_persetujuan)
                                    <span class="badge bg-gold-100 text-gold-700 ring-gold-300">Menunggu persetujuan</span>
                                @else
                                    <span @class(['badge', 'bg-emerald-50 text-emerald-700 ring-emerald-200' => $u->is_aktif, 'bg-slate-100 text-slate-600 ring-slate-200' => ! $u->is_aktif])>{{ $u->is_aktif ? 'Aktif' : 'Nonaktif' }}</span>
                                @endif
                            </td>
                            <td class="td whitespace-nowrap text-right">
                                <button type="button" wire:click="sunting({{ $u->id_user }})" class="btn-ghost btn-kecil">Ubah</button>
                                @if ($u->menunggu_persetujuan)
                                    <button type="button" wire:click="setujuiPendaftaran({{ $u->id_user }})" class="btn-navy btn-kecil">Setujui</button>
                                @elseif ($u->id_user !== auth()->id())
                                    <button type="button" wire:click="alihkanStatus({{ $u->id_user }})"
                                            @if ($u->is_aktif) wire:confirm="Nonaktifkan akun ini? Pengguna tidak akan dapat masuk." @endif
                                            @class(['btn-kecil', 'btn-ghost' => ! $u->is_aktif, 'btn-bahaya' => $u->is_aktif])>
                                        {{ $u->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="td py-10 text-center text-navy-500">Tidak ada pengguna yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
