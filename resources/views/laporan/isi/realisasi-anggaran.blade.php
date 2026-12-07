@use('App\Support\Format')

@forelse ($hasil['kegiatan'] as $k)
    <h3>{{ $k['nama_kegiatan'] }}</h3>
    <table>
        <thead><tr>
            <th>#</th><th>Uraian</th><th>Kategori</th>
            <th class="kanan">Anggaran</th><th class="kanan">Realisasi</th><th class="kanan">Sisa</th><th class="kanan">%</th>
        </tr></thead>
        <tbody>
            @foreach ($k['rincian'] as $r)
                <tr>
                    <td>{{ $r['no_rincian'] }}</td><td>{{ $r['uraian'] }}</td><td>{{ $r['kategori'] }}</td>
                    <td class="kanan">{{ Format::rupiah($r['anggaran']) }}</td>
                    <td class="kanan">{{ Format::rupiah($r['realisasi']) }}</td>
                    <td class="kanan">{{ Format::rupiah($r['sisa']) }}</td>
                    <td class="kanan">{{ number_format($r['persen_realisasi'], 1, ',', '.') }}%</td>
                </tr>
            @endforeach
            <tr class="total">
                <td colspan="3">Total</td>
                <td class="kanan">{{ Format::rupiah($k['total_anggaran']) }}</td>
                <td class="kanan">{{ Format::rupiah($k['total_realisasi']) }}</td>
                <td class="kanan">{{ Format::rupiah($k['total_sisa']) }}</td>
                <td class="kanan">{{ $k['total_anggaran'] > 0 ? number_format($k['total_realisasi'] / $k['total_anggaran'] * 100, 1, ',', '.') : '0' }}%</td>
            </tr>
        </tbody>
    </table>
@empty
    <p class="kosong">Belum ada kegiatan dengan RAB yang disetujui.</p>
@endforelse
