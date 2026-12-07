@props(['judul', 'nilai', 'keterangan' => null, 'nada' => 'navy', 'ikon' => 'dokumen', 'href' => null])

@php
    // Kartu putih: ikon dalam kotak berwarna lembut. Kelas ditulis utuh agar terdeteksi Tailwind.
    $ikonKelas = match ($nada) {
        'biru' => 'bg-stat-biru/10 text-stat-biru',
        'langit' => 'bg-stat-langit/10 text-stat-langit',
        'hijau' => 'bg-stat-hijau/10 text-stat-hijau',
        'marun' => 'bg-stat-marun/10 text-stat-marun',
        'oranye' => 'bg-stat-oranye/10 text-stat-oranye',
        'merah' => 'bg-stat-merah/10 text-stat-merah',
        'emas' => 'bg-gold-100 text-gold-700',
        'ungu' => 'bg-stat-ungu/10 text-stat-ungu',
        default => 'bg-navy-50 text-navy-700',
    };
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" wire:navigate @endif
    {{ $attributes->merge(['class' => 'kartu block p-5'.($href ? ' transition hover:-translate-y-0.5 hover:shadow-md' : '')]) }}>
    <div class="flex items-center gap-3">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg {{ $ikonKelas }}" aria-hidden="true">
            <x-ikon :nama="$ikon" />
        </span>
        <p class="min-w-0 text-xs font-semibold uppercase leading-snug tracking-wide text-navy-700">{{ $judul }}</p>
    </div>
    {{-- Baris sendiri selebar kartu; spasi tak terputus menjaga "Rp" dan angka tetap menyatu. --}}
    <p class="mt-3 whitespace-nowrap font-display text-2xl font-extrabold leading-tight tracking-tight text-ink">{{ str_replace(' ', "\u{00A0}", (string) $nilai) }}</p>
    @if ($keterangan)
        <p class="mt-1 text-xs text-navy-500">{{ $keterangan }}</p>
    @endif
</{{ $tag }}>
