@props(['nama', 'kelas' => 'h-5 w-5'])

@php
    $jalur = [
        'dasbor' => 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10',
        'dokumen' => 'M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6',
        'tambah' => 'M12 5v14M5 12h14',
        'dompet' => 'M3 7h16a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2zM3 7l2-3h12M16 14h2',
        'pindai' => 'M4 8V5a1 1 0 011-1h3M16 4h3a1 1 0 011 1v3M20 16v3a1 1 0 01-1 1h-3M8 20H5a1 1 0 01-1-1v-3M4 12h16',
        'uang' => 'M3 7h18v10H3zM12 9.5a2.5 2.5 0 100 5 2.5 2.5 0 000-5zM6 10v4M18 10v4',
        'periksa' => 'M9 12l2 2 4-4M12 3l8 3v6c0 4.5-3.2 8.2-8 9-4.8-.8-8-4.5-8-9V6z',
        'keluar' => 'M15 17l5-5-5-5M20 12H9M9 4H5a1 1 0 00-1 1v14a1 1 0 001 1h4',
        'menu' => 'M4 7h16M4 12h16M4 17h16',
        'tutup' => 'M6 6l12 12M18 6L6 18',
        'jam' => 'M12 7v5l3 2M12 3a9 9 0 100 18 9 9 0 000-18z',
        'centang' => 'M5 12l5 5 9-10',
        'panah' => 'M5 12h14M13 6l6 6-6 6',
        'hapus' => 'M5 7h14M10 11v6M14 11v6M7 7l1 12h8l1-12M9 7V4h6v3',
        'laporan' => 'M4 20V4M4 20h16M8 16v-5M12 16V8M16 16v-3',
        'kalender' =>'M7 3v3M17 3v3M4 8h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z',
        'bangunan' => 'M4 20V9l8-5 8 5v11M9 20v-6h6v6M3 20h18',
        'peringatan' => 'M12 4l9 16H3zM12 10v4M12 17.5v.01',
        'kotak' => 'M5 5h14v14H5z',
        'kubus' => 'M12 3l8 4.5v9L12 21l-8-4.5v-9zM12 12l8-4.5M12 12v9M12 12L4 7.5',
        'lonceng' => 'M6 17v-6a6 6 0 1112 0v6l1.5 2h-15zM10 21h4',
        'cari' => 'M11 4a7 7 0 100 14 7 7 0 000-14zM20 20l-4-4',
        'orang' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0',
        'unggah' =>'M12 16V4m0 0l-4 4m4-4l4 4M4 16v3a1 1 0 001 1h14a1 1 0 001-1v-3',
    ];
@endphp

<svg {{ $attributes->merge(['class' => $kelas]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="{{ $jalur[$nama] ?? $jalur['dokumen'] }}" />
</svg>
