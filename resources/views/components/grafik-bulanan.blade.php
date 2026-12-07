@use('App\Support\Format')

@props(['data', 'jenis' => 'batang', 'warna' => '#009f3d', 'judul'])

@php
    /** @var list<float|int> $data 12 nilai (Jan–Des) */
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $nilai = array_map('floatval', array_pad(array_slice($data, 0, 12), 12, 0));

    // Sumbu Y: skala "bagus" (1, 2, 2,5, 5 × 10^n) dengan 4 interval.
    $maks = max($nilai);
    if ($maks <= 0) {
        $langkah = 1;
    } else {
        $mentah = $maks / 4;
        $pangkat = 10 ** floor(log10($mentah));
        $langkah = $pangkat;
        foreach ([1, 2, 2.5, 5, 10] as $pengali) {
            $langkah = $pengali * $pangkat;
            if ($langkah >= $mentah) {
                break;
            }
        }
    }
    $puncak = $langkah * 4;

    // Geometri (satuan viewBox).
    $lebar = 440; $tinggi = 230;
    $kiri = 46; $kanan = 12; $atas = 14; $bawah = 28;
    $areaW = $lebar - $kiri - $kanan;
    $areaH = $tinggi - $atas - $bawah;
    $x = fn (int $i) => $kiri + ($areaW / 12) * ($i + 0.5);
    $y = fn (float $v) => $atas + $areaH - ($puncak > 0 ? $v / $puncak : 0) * $areaH;

    $titik = [];
    foreach ($nilai as $i => $v) {
        $titik[] = round($x($i), 1).','.round($y($v), 1);
    }
    $ringkasan = collect($nilai)->map(fn ($v, $i) => $bulan[$i].': '.Format::rupiah($v))->implode('; ');
    $idJudul = 'grafik-'.md5($judul);
@endphp

<svg viewBox="0 0 {{ $lebar }} {{ $tinggi }}" class="h-auto w-full" role="img" aria-labelledby="{{ $idJudul }}">
    <title id="{{ $idJudul }}">{{ $judul }} per bulan. {{ $ringkasan }}</title>

    {{-- Garis bantu dan label sumbu Y --}}
    @for ($t = 0; $t <= 4; $t++)
        @php($nilaiTick = $langkah * $t)
        <line x1="{{ $kiri }}" x2="{{ $lebar - $kanan }}" y1="{{ round($y($nilaiTick), 1) }}" y2="{{ round($y($nilaiTick), 1) }}" stroke="#e6e1d0" stroke-width="1" />
        <text x="{{ $kiri - 6 }}" y="{{ round($y($nilaiTick), 1) + 3.5 }}" text-anchor="end" font-size="10" fill="#5a6f7d">{{ $maks > 0 ? Format::ringkas($nilaiTick) : $t }}</text>
    @endfor

    {{-- Label sumbu X --}}
    @foreach ($bulan as $i => $nama)
        <text x="{{ round($x($i), 1) }}" y="{{ $tinggi - 9 }}" text-anchor="middle" font-size="10" fill="#5a6f7d">{{ $nama }}</text>
    @endforeach

    @if ($jenis === 'batang')
        @php($lebarBatang = $areaW / 12 * 0.5)
        @foreach ($nilai as $i => $v)
            @php($tinggiBatang = max($v > 0 ? 2 : 0, ($puncak > 0 ? $v / $puncak : 0) * $areaH))
            <rect x="{{ round($x($i) - $lebarBatang / 2, 1) }}" y="{{ round($atas + $areaH - $tinggiBatang, 1) }}" width="{{ round($lebarBatang, 1) }}" height="{{ round($tinggiBatang, 1) }}" rx="2" fill="{{ $warna }}">
                <title>{{ $bulan[$i] }}: {{ Format::rupiah($v) }}</title>
            </rect>
        @endforeach
    @else
        <polygon points="{{ round($x(0), 1) }},{{ $atas + $areaH }} {{ implode(' ', $titik) }} {{ round($x(11), 1) }},{{ $atas + $areaH }}" fill="{{ $warna }}" fill-opacity="0.14" />
        <polyline points="{{ implode(' ', $titik) }}" fill="none" stroke="{{ $warna }}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />
        @foreach ($nilai as $i => $v)
            @if ($v > 0)
                <circle cx="{{ round($x($i), 1) }}" cy="{{ round($y($v), 1) }}" r="3" fill="#fff" stroke="{{ $warna }}" stroke-width="2">
                    <title>{{ $bulan[$i] }}: {{ Format::rupiah($v) }}</title>
                </circle>
            @endif
        @endforeach
    @endif
</svg>
