<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul }}</title>
    <style>
        @page { margin: 28mm 16mm 20mm 16mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #101418; }
        header { position: fixed; top: -20mm; left: 0; right: 0; border-bottom: 2px solid #ffc72c; padding-bottom: 4px; }
        header .merek { font-size: 16px; font-weight: bold; letter-spacing: 1px; }
        header .merek span { color: #a05f00; }
        header .org { font-size: 8px; color: #006aa3; }
        footer { position: fixed; bottom: -14mm; left: 0; right: 0; font-size: 8px; color: #5a6f7d; border-top: 1px solid #dbe8f1; padding-top: 3px; }
        h1 { font-size: 15px; margin: 0 0 2px 0; }
        .periode { color: #006aa3; margin: 0 0 10px 0; }
        h3 { font-size: 11px; margin: 14px 0 4px 0; color: #123b6b; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        th { background: #101418; color: #fff; text-align: left; padding: 4px 6px; font-size: 9px; }
        td { border-bottom: 1px solid #dbe8f1; padding: 4px 6px; vertical-align: top; }
        .kanan { text-align: right; }
        tr.sub td { font-weight: bold; }
        tr.total td { background: #fff3c9; font-weight: bold; border-bottom: 1px solid #ffc72c; }
        .kosong, .catatan { color: #5a6f7d; font-style: italic; }
        .tanda-tangan { margin-top: 36px; width: 100%; }
        .tanda-tangan td { border: 0; width: 50%; text-align: center; padding-top: 4px; }
        .garis { margin-top: 54px; border-top: 1px solid #101418; width: 70%; margin-left: auto; margin-right: auto; padding-top: 3px; }
    </style>
</head>
<body>
    <header>
        <img src="{{ public_path('logo-syntera.png') }}" style="height:34px;">
        <div class="org">Sistem Informasi Keuangan &amp; Event Costing · Kantor Utama &amp; Kantor Cabang</div>
    </header>
    <footer>Dicetak {{ now()->translatedFormat('d F Y H:i') }} · Laporan ini disusun otomatis dari data SYNTERA.</footer>

    <main>
        <h1>{{ $judul }}</h1>
        <p class="periode">
            @isset($hasil['periode'])
                Periode {{ \Carbon\Carbon::parse($hasil['periode']['dari'])->translatedFormat('d F Y') }} s.d. {{ \Carbon\Carbon::parse($hasil['periode']['sampai'])->translatedFormat('d F Y') }}
            @else
                Posisi per {{ now()->translatedFormat('d F Y') }}
            @endisset
        </p>

        @include('laporan.isi.'.str_replace('_', '-', $hasil['jenis']), ['hasil' => $hasil])

        <table class="tanda-tangan">
            <tr>
                <td>Disusun oleh,<div class="garis">Petugas Keuangan</div></td>
                <td>Mengetahui,<div class="garis">Bendahara Utama</div></td>
            </tr>
        </table>
    </main>
</body>
</html>
