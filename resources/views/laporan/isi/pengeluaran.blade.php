@use('App\Support\Format')

<h3>Pengeluaran</h3>
<table>
    <thead><tr>
        <th>Tanggal</th><th>Kegiatan</th><th>Vendor</th><th>Deskripsi</th><th class="kanan">Total</th><th>Invoice</th>
    </tr></thead>
    <tbody>
        @forelse ($hasil['pengeluaran'] as $p)
            <tr>
                <td>{{ \Carbon\Carbon::parse($p['tgl_bayar'])->translatedFormat('d M Y') }}</td>
                <td>{{ $p['kegiatan'] }}</td><td>{{ $p['vendor'] }}</td><td>{{ $p['deskripsi'] }}</td>
                <td class="kanan">{{ Format::rupiah($p['total_pengeluaran']) }}</td>
                <td>{{ $p['no_invoice'] ? $p['no_invoice'].' · ' : '' }}{{ $p['status_invoice'] }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="kosong">Tidak ada pengeluaran pada periode ini.</td></tr>
        @endforelse
        <tr class="total"><td colspan="4">Total Pengeluaran</td><td class="kanan">{{ Format::rupiah($hasil['total_pengeluaran']) }}</td><td></td></tr>
    </tbody>
</table>

<h3>Reimbursement</h3>
<table>
    <thead><tr><th>Tanggal Diajukan</th><th>Kegiatan</th><th>Pengaju</th><th class="kanan">Total</th><th>Status</th></tr></thead>
    <tbody>
        @forelse ($hasil['reimbursement'] as $r)
            <tr>
                <td>{{ \Carbon\Carbon::parse($r['tgl_diajukan'])->translatedFormat('d M Y') }}</td>
                <td>{{ $r['kegiatan'] }}</td><td>{{ $r['pengaju'] }}</td>
                <td class="kanan">{{ Format::rupiah($r['total_diajukan']) }}</td><td>{{ $r['status'] }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="kosong">Tidak ada pengajuan reimbursement pada periode ini.</td></tr>
        @endforelse
        <tr class="total"><td colspan="3">Total Reimbursement Diajukan</td><td class="kanan">{{ Format::rupiah($hasil['total_reimbursement']) }}</td><td></td></tr>
    </tbody>
</table>
