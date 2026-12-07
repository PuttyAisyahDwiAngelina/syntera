<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Masuk' }} — SYNTERA</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{-- Warna halaman masuk dibekukan (tidak ikut perubahan palet aplikasi). --}}
<body class="bg-navy-950" style="--color-navy-950:#0b2545;--color-navy-800:#123b6b;--color-navy-700:#163f73;--color-ink:#0b2545">
    <div class="relative h-dvh overflow-hidden bg-[linear-gradient(135deg,#0f3b73_0%,#0b2545_42%,#071a33_100%)]">
    {{-- Garis lima warna cincin di bagian atas --}}
    <div class="absolute inset-x-0 top-0 z-10 flex h-[3px]" aria-hidden="true"><span class="flex-1 bg-stat-biru"></span><span class="flex-1 bg-stat-emas"></span><span class="flex-1 bg-white"></span><span class="flex-1 bg-stat-hijau"></span><span class="flex-1 bg-stat-merah"></span></div>

    {{-- Cahaya latar: pendar warna cincin yang lembut agar latar terasa hidup --}}
    <div class="pointer-events-none absolute inset-y-0 right-0 w-3/5 bg-[linear-gradient(to_left,rgba(0,133,199,.42)_0%,rgba(18,59,107,.22)_45%,transparent_100%)]" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -right-24 -top-24 h-[26rem] w-[26rem] rounded-full bg-[#33a3d9]/30 blur-[110px]" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -left-24 -top-24 h-[28rem] w-[28rem] rounded-full bg-[#0085c7]/30 blur-[110px]" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-32 -right-16 h-[26rem] w-[26rem] rounded-full bg-[#ffc72c]/20 blur-[120px]" aria-hidden="true"></div>
    <div class="pointer-events-none absolute left-1/3 top-1/2 h-72 w-72 -translate-y-1/2 rounded-full bg-[#009f3d]/10 blur-[110px]" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-20 left-10 h-64 w-64 rounded-full bg-[#df0024]/10 blur-[110px]" aria-hidden="true"></div>
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_center,transparent_40%,rgba(3,12,28,.45)_100%)]" aria-hidden="true"></div>

    {{-- Hiasan latar: lingkaran besar dan pola logo SYNTERA kecil-kecil yang sangat samar --}}
    <div class="pointer-events-none absolute -inset-1/4 -rotate-12 opacity-[0.08]" aria-hidden="true"
         style="background-image:url('{{ asset('pola-logo.png') }}');background-size:330px auto;background-repeat:repeat"></div>
    <div class="pointer-events-none absolute -right-32 -top-32 h-96 w-96 rounded-full border-[36px] border-gold-500/15" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-40 -left-24 h-[28rem] w-[28rem] rounded-full border-[44px] border-navy-800" aria-hidden="true"></div>

    <main class="relative z-10 flex h-full flex-col items-center justify-center px-4">
        <div class="w-full max-w-md rounded-3xl bg-paper px-8 py-6 shadow-[0_25px_70px_-10px_rgba(0,0,0,.55)] ring-1 ring-white/50 sm:px-9">
            <img src="{{ asset('logo-syntera-transparan.png') }}" alt="SYNTERA" class="mx-auto mb-3 h-[4.5rem] w-auto">
            {{ $slot }}
        </div>

        <p class="mt-5 text-center font-display text-base font-bold text-[#ffe066]">Kelola keuangan kegiatan dengan rapi dan transparan.</p>
        <p class="mt-2 text-center text-xs uppercase tracking-widest text-navy-200">Kantor Utama · Kantor Cabang</p>
    </main>
    </div>
</body>
</html>
