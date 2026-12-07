<x-layouts.tamu title="Masuk">
    <div>
        <h2 class="text-center font-display text-2xl font-bold text-ink">Selamat datang kembali</h2>
        <p class="mt-1 text-center text-sm text-navy-500">Masuk dengan akun Cabang atau Utama untuk melanjutkan.</p>

        <form method="POST" action="{{ route('login.proses') }}" class="mt-4 space-y-3">
            @csrf

            @if (session('status'))
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <div>
                <label for="email" class="label">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="input" required autofocus autocomplete="username">
            </div>

            <div>
                <label for="password" class="label">Kata sandi</label>
                <input id="password" type="password" name="password" class="input" required autocomplete="current-password">
            </div>

            <label class="flex items-center gap-2 text-sm text-navy-800">
                <input type="checkbox" name="ingat" value="1" class="rounded border-navy-200 text-gold-500 focus:ring-gold-500">
                Ingat saya
            </label>

            <button type="submit" class="btn-navy w-full py-2.5">Masuk</button>
        </form>

        <p class="mt-4 text-center text-sm text-navy-700">Belum punya akun? <a href="{{ route('registrasi') }}" class="font-semibold text-navy-800 underline hover:text-gold-700">Daftar</a></p>
    </div>
    <p class="mt-3 border-t border-[#e3d7ad] pt-3 text-center text-xs text-navy-500">Sesi berakhir otomatis setelah 30 menit tidak aktif.</p>
</x-layouts.tamu>
