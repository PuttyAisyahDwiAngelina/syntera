<x-layouts.tamu title="Daftar">
    <div>
        <h2 class="font-display text-2xl font-bold text-ink">Daftar</h2>
        <p class="mt-1 text-sm text-navy-500">
            Buat akun baru sebagai petugas Cabang.
            @if ($perluPersetujuan) Akun aktif setelah disetujui Utama. @endif
        </p>

        <form method="POST" action="{{ route('registrasi.proses') }}" class="mt-4 space-y-3">
            @csrf

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert">
                    {{ $errors->count() > 1 ? 'Periksa kembali isian Anda.' : $errors->first() }}
                </div>
            @endif

            <div>
                <label for="nama_lengkap" class="label">Nama lengkap</label>
                <input id="nama_lengkap" type="text" name="nama_lengkap" value="{{ old('nama_lengkap') }}" class="input" maxlength="120" required autofocus autocomplete="name">
                @error('nama_lengkap') <p class="galat">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="label">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="input" maxlength="255" required autocomplete="username">
                @error('email') <p class="galat">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="label">Kata sandi</label>
                <input id="password" type="password" name="password" class="input" required autocomplete="new-password">
                <p class="mt-1 text-xs text-navy-500">Minimal 10 karakter, huruf besar dan kecil, serta angka.</p>
                @error('password') <p class="galat">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password_confirmation" class="label">Ulangi kata sandi</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="input" required autocomplete="new-password">
            </div>

            <button type="submit" class="btn-navy w-full py-2.5">Daftar</button>
        </form>

        <p class="mt-5 text-center text-sm text-navy-700">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-navy-800 underline hover:text-gold-700">Masuk</a></p>
    </div>
</x-layouts.tamu>
