@use('App\Support\Format')

<div>
    <div class="mb-6">
        <a href="{{ route('reimbursement.daftar') }}" wire:navigate class="text-sm font-semibold text-navy-700 hover:text-gold-700">← Kembali ke reimbursement</a>
        <h1 class="judul-halaman mt-2">Ajukan Reimbursement</h1>
        <p class="mt-1 text-sm text-navy-500">Ajukan penggantian biaya beserta buktinya.</p>
    </div>

    <form wire:submit="simpan" class="space-y-5">
        <section class="kartu p-5">
            <h2 class="font-display text-lg font-bold">Kegiatan &amp; rekening penerima</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="kegiatan" class="label">Kegiatan</label>
                    <select id="kegiatan" wire:model.live="idKegiatan" class="input sm:max-w-md">
                        <option value="">— Pilih kegiatan dengan RAB disetujui —</option>
                        @foreach ($kegiatan as $k)
                            <option value="{{ $k->id_kegiatan }}">{{ $k->nama_kegiatan }}</option>
                        @endforeach
                    </select>
                    @error('idKegiatan') <p class="galat">{{ $message }}</p> @enderror

                    @if ($this->pengajuanAktif)
                        <p class="mt-2 rounded-lg border border-gold-300 bg-gold-100 px-3 py-2 text-sm text-gold-700" role="alert">
                            Kegiatan ini masih memiliki pengajuan aktif ({{ $this->pengajuanAktif->status->label() }}, {{ Format::rupiah($this->pengajuanAktif->total_diajukan) }}).
                            Pengajuan baru baru dapat dibuat setelah pengajuan tersebut selesai (AB-08).
                        </p>
                    @endif
                </div>
                <div>
                    <label for="bank" class="label">Nama bank</label>
                    <input id="bank" type="text" wire:model="namaBank" class="input" maxlength="60" placeholder="mis. Bank Mandiri">
                    @error('namaBank') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="rek" class="label">Nomor rekening</label>
                    <input id="rek" type="text" inputmode="numeric" wire:model="noRekening" class="input" maxlength="30" autocomplete="off">
                    @error('noRekening') <p class="galat">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="atas" class="label">Atas nama</label>
                    <input id="atas" type="text" wire:model="atasNama" class="input" maxlength="120">
                    @error('atasNama') <p class="galat">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <section class="kartu overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4">
                <h2 class="font-display text-lg font-bold">Rincian biaya &amp; bukti</h2>
                <button type="button" wire:click="tambahBaris" class="btn-ghost btn-kecil" @disabled(! $idKegiatan)><x-ikon nama="tambah" class="h-4 w-4" /> Tambah rincian</button>
            </div>

            @if (! $idKegiatan)
                <p class="px-5 pb-6 text-sm text-navy-500">Pilih kegiatan terlebih dahulu.</p>
            @else
                <div class="space-y-4 px-5 pb-5">
                    @foreach ($detail as $i => $baris)
                        <div wire:key="detail-{{ $i }}" class="rounded-lg border border-navy-100 p-4">
                            <div class="grid gap-3 sm:grid-cols-[1fr_11rem_auto]">
                                <div>
                                    <label class="label" for="pos-{{ $i }}">Pos RAB</label>
                                    <select id="pos-{{ $i }}" wire:model="detail.{{ $i }}.no_rincian" class="input">
                                        <option value="">— Pilih pos RAB —</option>
                                        @foreach ($this->rincian as $r)
                                            <option value="{{ $r['no_rincian'] }}">{{ $r['label'] }}</option>
                                        @endforeach
                                    </select>
                                    @error("detail.$i.no_rincian") <p class="galat">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="label" for="jml-{{ $i }}">Jumlah (Rp)</label>
                                    <input id="jml-{{ $i }}" type="number" min="0" step="1" wire:model.live.debounce.300ms="detail.{{ $i }}.jumlah" class="input">
                                    @error("detail.$i.jumlah") <p class="galat">{{ $message }}</p> @enderror
                                </div>
                                <div class="flex items-end">
                                    @if (count($detail) > 1)
                                        <button type="button" wire:click="hapusBaris({{ $i }})" class="rounded-lg p-2 text-red-700 hover:bg-red-50" aria-label="Hapus rincian {{ $i + 1 }}"><x-ikon nama="hapus" class="h-4 w-4" /></button>
                                    @endif
                                </div>
                            </div>
                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="label" for="ket-{{ $i }}">Keterangan <span class="font-normal text-navy-500">(opsional)</span></label>
                                    <input id="ket-{{ $i }}" type="text" wire:model="detail.{{ $i }}.keterangan" class="input" maxlength="255">
                                </div>
                                <div>
                                    <label class="label" for="bukti-{{ $i }}">Bukti pengeluaran (JPG, PNG, PDF · maks 5 MB)</label>
                                    <input id="bukti-{{ $i }}" type="file" wire:model="detail.{{ $i }}.bukti" accept="image/jpeg,image/png,application/pdf"
                                           class="block w-full text-sm text-navy-800 file:mr-3 file:rounded-lg file:border-0 file:bg-navy-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-navy-800 hover:file:bg-navy-100">
                                    <div wire:loading wire:target="detail.{{ $i }}.bukti" class="mt-1 text-xs text-navy-500">Mengunggah…</div>
                                    @error("detail.$i.bukti") <p class="galat">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="flex items-center justify-between bg-navy-950 px-5 py-3 text-white">
                <span class="text-sm font-semibold uppercase tracking-wide">Total diajukan</span>
                <span class="font-display text-lg font-bold text-gold-300 tabular-nums">{{ Format::rupiah($this->total) }}</span>
            </div>
        </section>

        <div class="flex justify-end gap-3">
            <a href="{{ route('reimbursement.daftar') }}" wire:navigate class="btn-ghost">Batal</a>
            <button type="submit" class="btn-gold" wire:loading.attr="disabled" wire:target="simpan,detail">
                <span wire:loading.remove wire:target="simpan">Ajukan Reimbursement</span>
                <span wire:loading wire:target="simpan">Memproses…</span>
            </button>
        </div>
    </form>
</div>
