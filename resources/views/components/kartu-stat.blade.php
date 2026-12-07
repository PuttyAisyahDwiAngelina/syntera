@props(['warna' => 'biru', 'judul', 'nilai', 'ikon' => 'dokumen', 'href' => null])

@php
    // Kelas ditulis utuh agar terdeteksi Tailwind.
    $latar = match ($warna) {
        'langit' => 'bg-stat-langit text-white',
        'hijau' => 'bg-stat-hijau text-white',
        'marun' => 'bg-stat-marun text-white',
        'oranye' => 'bg-stat-oranye text-white',
        'merah' => 'bg-stat-merah text-white',
        'emas' => 'bg-stat-emas text-ink',
        'ungu' => 'bg-stat-ungu text-white',
        default => 'bg-stat-biru text-white',
    };
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" wire:navigate @endif
    {{ $attributes->merge(['class' => "relative block overflow-hidden rounded-lg p-4 shadow-kartu {$latar}".($href ? ' transition hover:brightness-110' : '')]) }}>
    <div class="flex items-start justify-between gap-2">
        <p class="text-xs font-medium leading-snug opacity-90">{{ $judul }}</p>
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/20" aria-hidden="true">
            <x-ikon :nama="$ikon" class="h-[18px] w-[18px]" />
        </span>
    </div>
    <p class="mt-1 whitespace-nowrap text-2xl font-bold tabular-nums leading-tight">{{ $nilai }}</p>
</{{ $tag }}>
