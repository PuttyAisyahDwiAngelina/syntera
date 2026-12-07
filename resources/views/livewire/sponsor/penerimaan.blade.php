@use('App\Support\Format')

<div>
    <div class="mb-6">
        <h1 class="judul-halaman">Dana Sponsor</h1>
        <p class="mt-1 max-w-3xl text-sm text-navy-500">Catat dana sponsor yang diterima.</p>
    </div>

    <form wire:submit="simpan" class="kartu p-5">
        <h2 class="font-display text-lg font-bold">Catat penerimaan dana</h2>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <div class="flex items-center justify-between">
                    <label for="sponsor" class="label">Sponsor</label>
                    <label class="mb-1 flex items-center gap-1.5 text-xs text-navy-700">
                        <input type="checkbox" wire:model.live="sponsorBaru" class="rounded border-navy-200 text-gold-500 focus:ring-gold-500"> Sponsor baru
                    </label>
                </div>
                @if ($sponsorBaru)
                    <input id="sponsor" type="text" wire:model="namaSponsorBaru" class="input" placeholder="Nama sponsor" maxlength="150">
                    @error('namaSponsorBaru') <p class="galat">{{ $message }}</p> @enderror
                    <input type="text" wire:model="teleponSponsorBaru" class="input mt-2" placeholder="Telepon (opsional)" maxlength="20" aria-label="Telepon sponsor">
                    @error('teleponSponsorBaru') <p class="galat">{{ $message }}</p> @enderror
                @else
                    <select id="sponsor" wire:model="idSponsor" class="input">
                        <option value="">— Pilih sponsor —</option>
                        @foreach ($daftarSponsor as $s)
                            <option value="{{ $s->id_sponsor }}">{{ $s->nama_sponsor }}</option>
                        @endforeach
                    </select>
                    @error('idSponsor') <p class="galat">{{ $message }}</p> @enderror
                @endif
            </div>
            <div>
                <label for="kegiatan" class="label">Kegiatan yang didanai</label>
                <select id="kegiatan" wire:model="idKegiatan" class="input">
                    <option value="">— Pilih kegiatan —</option>
                    @foreach ($daftarKegiatan as $k)
                        <option value="{{ $k->id_kegiatan }}">{{ $k->nama_kegiatan }}</option>
                    @endforeach
                </select>
                @error('idKegiatan') <p class="galat">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="tgl" class="label">Tanggal diterima</label>
                <input id="tgl" type="date" wire:model="tglTerima" max="{{ now()->toDateString() }}" class="input">
                @error('tglTerima') <p class="galat">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="jumlah" class="label">Jumlah diterima (Rp)</label>
                <input id="jumlah" type="number" min="0" step="1" wire:model="jumlah" class="input">
                @error('jumlah') <p class="galat">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="bukti" class="label">No. bukti transfer <span class="font-normal text-navy-500">(opsional)</span></label>
                <input id="bukti" type="text" wire:model="noBukti" class="input" maxlength="60">
                @error('noBukti') <p class="galat">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="ket" class="label">Keterangan <span class="font-normal text-navy-500">(opsional)</span></label>
                <input id="ket" type="text" wire:model="keterangan" class="input" maxlength="255">
                @error('keterangan') <p class="galat">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="mt-5 flex justify-end">
            <button type="submit" class="btn-gold" wire:loading.attr="disabled" wire:target="simpan">Simpan Penerimaan</button>
        </div>
    </form>

    <section class="kartu mt-6 overflow-hidden">
        <h2 class="px-5 py-4 font-display text-lg font-bold">Posisi dana sponsor per kegiatan</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-navy-100">
                <thead class="bg-navy-50"><tr>
                    <th class="th">Kegiatan</th><th class="th text-right">Diterima</th><th class="th text-right">Biaya terealisasi</th>
                    <th class="th text-right">Pendapatan diakui</th><th class="th text-right">Liabilitas (di muka)</th>
                </tr></thead>
                <tbody class="divide-y divide-navy-100">
                    @forelse ($posisi as $p)
                        <tr class="hover:bg-paper-soft">
                            <td class="td font-semibold">{{ $p['kegiatan'] }}</td>
                            <td class="td text-right tabular-nums">{{ Format::rupiah($p['diterima']) }}</td>
                            <td class="td text-right tabular-nums">{{ Format::rupiah($p['biaya_terealisasi']) }}</td>
                            <td class="td text-right font-semibold tabular-nums text-emerald-700">{{ Format::rupiah($p['pendapatan_diakui']) }}</td>
                            <td class="td text-right font-semibold tabular-nums text-gold-700">{{ Format::rupiah($p['dana_diterima_di_muka']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="td py-8 text-center text-navy-500">Belum ada dana sponsor yang dicatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="kartu mt-6 overflow-hidden">
        <h2 class="px-5 py-4 font-display text-lg font-bold">Penerimaan terbaru</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-navy-100">
                <thead class="bg-navy-50"><tr><th class="th">Tanggal</th><th class="th">Sponsor</th><th class="th">Kegiatan</th><th class="th text-right">Jumlah</th></tr></thead>
                <tbody class="divide-y divide-navy-100">
                    @forelse ($terbaru as $t)
                        <tr class="hover:bg-paper-soft">
                            <td class="td text-xs text-navy-500">{{ Format::tanggal($t->tgl_terima) }}</td>
                            <td class="td font-semibold">{{ $t->sponsor->nama_sponsor }}</td>
                            <td class="td">{{ $t->kegiatan->nama_kegiatan }}</td>
                            <td class="td text-right tabular-nums">{{ Format::rupiah($t->jumlah_diterima) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="td py-8 text-center text-navy-500">Belum ada penerimaan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
