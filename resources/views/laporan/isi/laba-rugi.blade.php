@use('App\Support\Format')

@foreach ($hasil['kegiatan'] as $k)
    <h3>{{ $k['nama_kegiatan'] }}</h3>
    <table>
        <thead><tr><th>Akun</th><th class="kanan">Jumlah</th></tr></thead>
        <tbody>
            <tr class="sub"><td>Pendapatan Sponsor (diakui sesuai realisasi biaya)</td><td class="kanan">{{ Format::rupiah($k['pendapatan_sponsor']) }}</td></tr>
            @forelse ($k['beban'] as $b)
                <tr><td>{{ $b['kode_akun'] }} — {{ $b['nama_akun'] }}</td><td class="kanan">({{ Format::rupiah($b['jumlah']) }})</td></tr>
            @empty
                <tr><td colspan="2" class="kosong">Tidak ada beban pada periode ini.</td></tr>
            @endforelse
            <tr class="sub"><td>Total Beban</td><td class="kanan">({{ Format::rupiah($k['total_beban']) }})</td></tr>
            <tr class="total"><td>Laba / (Rugi)</td><td class="kanan">{{ $k['laba_rugi'] < 0 ? '('.Format::rupiah(abs($k['laba_rugi'])).')' : Format::rupiah($k['laba_rugi']) }}</td></tr>
        </tbody>
    </table>
    <p class="catatan">Dana sponsor diterima di muka (liabilitas, belum diakui pendapatan): {{ Format::rupiah($k['dana_sponsor_di_muka']) }}</p>
@endforeach

<h3>Konsolidasi</h3>
<table>
    <tbody>
        <tr><td>Pendapatan Sponsor</td><td class="kanan">{{ Format::rupiah($hasil['konsolidasi']['pendapatan_sponsor']) }}</td></tr>
        <tr><td>Total Beban</td><td class="kanan">({{ Format::rupiah($hasil['konsolidasi']['total_beban']) }})</td></tr>
        <tr class="total"><td>Laba / (Rugi)</td><td class="kanan">{{ $hasil['konsolidasi']['laba_rugi'] < 0 ? '('.Format::rupiah(abs($hasil['konsolidasi']['laba_rugi'])).')' : Format::rupiah($hasil['konsolidasi']['laba_rugi']) }}</td></tr>
        <tr><td>Dana Sponsor Diterima di Muka</td><td class="kanan">{{ Format::rupiah($hasil['konsolidasi']['dana_sponsor_di_muka']) }}</td></tr>
    </tbody>
</table>
