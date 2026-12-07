<div class="max-w-2xl">
    <h1 class="judul-halaman mb-6">Akun Saya</h1>

    <form wire:submit="simpan" class="kartu space-y-5 p-6">
        <dl class="grid gap-3 rounded-lg bg-navy-50 p-4 text-sm sm:grid-cols-2">
            <div><dt class="text-xs text-navy-500">Email</dt><dd class="font-semibold">{{ $user->email }}</dd></div>
            <div><dt class="text-xs text-navy-500">Peran</dt><dd class="font-semibold">{{ $user->getRoleNames()->implode(' & ') }}</dd></div>
        </dl>

        <div>
            <label for="nama" class="label">Nama lengkap</label>
            <input id="nama" type="text" wire:model="namaLengkap" class="input" maxlength="120">
            @error('namaLengkap') <p class="galat">{{ $message }}</p> @enderror
        </div>

        <fieldset class="space-y-4 border-t border-navy-100 pt-5">
            <legend class="font-display text-lg font-bold">Ganti kata sandi</legend>
            <div>
                <label for="sandi-lama" class="label">Kata sandi saat ini</label>
                <input id="sandi-lama" type="password" wire:model="password_saat_ini" class="input" autocomplete="current-password">
                @error('password_saat_ini') <p class="galat">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="sandi-baru" class="label">Kata sandi baru</label>
                    <input id="sandi-baru" type="password" wire:model="password" class="input" autocomplete="new-password">
                    <p class="mt-1 text-xs text-navy-500">Minimal 10 karakter, huruf besar dan kecil, serta angka.</p>
                    @error('password') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="sandi-ulang" class="label">Ulangi kata sandi baru</label>
                    <input id="sandi-ulang" type="password" wire:model="password_confirmation" class="input" autocomplete="new-password">
                </div>
            </div>
        </fieldset>

        <div class="flex justify-end"><button type="submit" class="btn-navy" wire:loading.attr="disabled" wire:target="simpan">Simpan perubahan</button></div>
    </form>
</div>
