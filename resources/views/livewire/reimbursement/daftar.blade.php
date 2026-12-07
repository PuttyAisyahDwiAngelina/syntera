@use('App\Support\Format')

<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="judul-halaman">Reimbursement</h1>
            <p class="mt-1 text-sm text-navy-500">{{ $sebagaiUtama ? 'Periksa, setujui, dan cairkan.' : 'Status pengajuan Anda.' }}</p>
        </div>
        @if (auth()->user()->isCabang())
            <a href="{{ route('reimbursement.ajukan') }}" wire:navigate class="btn-gold"><x-ikon nama="tambah" class="h-4 w-4" /> Ajukan Reimbursement</a>
        @endif
        <div class="w-full sm:w-56">
            <label for="status" class="label">Status</label>
            <select id="status" wire:model.live="status" class="input">
                <option value="">Semua status</option>
                @foreach ($pilihanStatus as $s)
                    <option value="{{ $s->value }}">{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="kartu overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-navy-100">
                <thead class="bg-navy-50"><tr>
                    <th class="th">Kegiatan</th>
                    <th class="th">Pengaju</th>
                    <th class="th text-right">Nilai</th>
                    <th class="th">Status</th>
                    <th class="th">Jejak keputusan</th>
                    @if ($sebagaiUtama) <th class="th"></th> @endif
                </tr></thead>
                <tbody class="divide-y divide-navy-100">
                    @forelse ($daftar as $r)
                        <tr wire:key="reimb-{{ $r->id_reimbursement }}" @class(['align-top', 'hover:bg-paper-soft' => $diperiksa !== $r->id_reimbursement, 'bg-navy-100/70 shadow-[inset_4px_0_0_0_var(--color-navy-800)]' => $diperiksa === $r->id_reimbursement])>
                            <td class="td">
                                <button type="button" wire:click="periksa({{ $r->id_reimbursement }})" class="group flex items-start gap-2 text-left font-semibold hover:text-navy-700" aria-expanded="{{ $diperiksa === $r->id_reimbursement ? 'true' : 'false' }}">
                                    <svg class="mt-1 h-3.5 w-3.5 shrink-0 text-navy-500 transition {{ $diperiksa === $r->id_reimbursement ? 'rotate-90' : '' }}" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M7 4l6 6-6 6V4z"/></svg>
                                    <span class="underline decoration-navy-200 decoration-dotted underline-offset-4 group-hover:decoration-navy-500">{{ $r->kegiatan->nama_kegiatan }}</span>
                                </button>
                                <span class="ml-5 block text-xs font-normal text-navy-500">{{ Format::tanggal($r->tgl_diajukan) }} · {{ $r->detail->count() }} rincian</span></td>
                            <td class="td">{{ $r->pengaju->nama_lengkap }}</td>
                            <td class="td text-right tabular-nums">{{ Format::rupiah($r->total_diajukan) }}</td>
                            <td class="td">
                                <x-status-badge :status="$r->status" />
                                @if ($r->alasan_penolakan)
                                    <span class="mt-1 block max-w-48 text-xs text-red-700">“{{ $r->alasan_penolakan }}”</span>
                                @endif
                            </td>
                            <td class="td text-xs text-navy-500">
                                @if ($r->penyetuju) Disetujui: {{ $r->penyetuju->nama_lengkap }}<br> @endif
                                @if ($r->pencair) Dicairkan: {{ $r->pencair->nama_lengkap }} ({{ Format::tanggal($r->tgl_dicairkan) }}) @endif
                                @if (! $r->penyetuju && ! $r->pencair) — @endif
                            </td>
                            @if ($sebagaiUtama)
                                <td class="td text-right whitespace-nowrap">
                                    @if ($r->status === \App\Enums\ReimbursementStatus::Disetujui && $r->id_pencair === null)
                                        @can('cairkan', $r)
                                            <button type="button" wire:click="bukaPanel({{ $r->id_reimbursement }}, 'cairkan')" class="btn-gold btn-kecil">Catat pencairan</button>
                                        @endcan
                                    @endif
                                </td>
                            @endif
                        </tr>

                        @if ($diperiksa === $r->id_reimbursement)
                            <tr wire:key="rincian-{{ $r->id_reimbursement }}" class="bg-navy-50 shadow-[inset_4px_0_0_0_var(--color-navy-800)]">
                                <td colspan="{{ $sebagaiUtama ? 6 : 5 }}" class="border-b-2 border-navy-200 px-4 py-5 sm:px-8">
                                    <p class="mb-3 inline-flex items-center gap-2 rounded-full bg-navy-800 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-white">Rincian pengajuan</p>
                                    <div class="grid gap-5 rounded-xl border border-navy-200 bg-white p-5 shadow-sm lg:grid-cols-3">
                                        <dl class="space-y-3 text-sm lg:col-span-1">
                                            <div><dt class="text-xs font-semibold uppercase tracking-wide text-navy-500">Kegiatan</dt><dd class="font-semibold">{{ $r->kegiatan->nama_kegiatan }}</dd></div>
                                            <div><dt class="text-xs font-semibold uppercase tracking-wide text-navy-500">Pengaju</dt><dd>{{ $r->pengaju->nama_lengkap }} · {{ Format::tanggal($r->tgl_diajukan) }}</dd></div>
                                            <div>
                                                <dt class="text-xs font-semibold uppercase tracking-wide text-navy-500">Rekening tujuan</dt>
                                                <dd>{{ $r->nama_bank }} · {{ $r->no_rekening }}<span class="block text-xs text-navy-500">a.n. {{ $r->atas_nama }}</span></dd>
                                            </div>
                                            <div><dt class="text-xs font-semibold uppercase tracking-wide text-navy-500">Total diajukan</dt><dd class="font-display text-lg font-extrabold">{{ Format::rupiah($r->total_diajukan) }}</dd></div>
                                        </dl>

                                        <div class="lg:col-span-2">
                                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-navy-500">Pos RAB yang diajukan</p>
                                            <div class="overflow-x-auto rounded-lg border border-navy-100">
                                                <table class="min-w-full divide-y divide-navy-100 text-sm">
                                                    <thead class="bg-navy-50"><tr>
                                                        <th class="th">Pos RAB</th><th class="th">Keterangan</th><th class="th text-right">Jumlah</th><th class="th">Bukti</th>
                                                    </tr></thead>
                                                    <tbody class="divide-y divide-navy-100">
                                                        @foreach ($rincianDiperiksa as $d)
                                                            <tr wire:key="dr-{{ $r->id_reimbursement }}-{{ $d['id_rab'] }}-{{ $d['no_rincian'] }}">
                                                                <td class="td">{{ $d['no_rincian'] }}. {{ $d['uraian'] }}<span class="block text-xs text-navy-500">{{ $d['kategori'] }}</span></td>
                                                                <td class="td">{{ $d['keterangan'] ?: '—' }}</td>
                                                                <td class="td text-right tabular-nums">{{ Format::rupiah($d['jumlah']) }}</td>
                                                                <td class="td">
                                                                    @if ($d['ada_bukti'])
                                                                        <a href="{{ route('reimbursement.bukti', [$r->id_reimbursement, $d['id_rab'], $d['no_rincian']]) }}" target="_blank" rel="noopener" class="font-semibold text-navy-700 underline hover:text-gold-700">Lihat bukti</a>
                                                                    @else
                                                                        <span class="text-navy-500">—</span>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>

                                            @can('putuskan', $r)
                                                <div class="mt-4 flex flex-wrap items-center justify-end gap-2">
                                                    <p class="mr-auto text-xs text-navy-500">Pastikan rincian dan bukti sudah sesuai sebelum memutuskan.</p>
                                                    <button type="button" wire:click="bukaPanel({{ $r->id_reimbursement }}, 'tolak')" class="btn-ghost">Tolak</button>
                                                    <button type="button" wire:click="setujui({{ $r->id_reimbursement }})" wire:confirm="Setujui reimbursement ini?" class="btn-navy"><x-ikon nama="centang" class="h-4 w-4" /> Setujui</button>
                                                </div>
                                            @endcan
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endif
                        @if ($terbuka === $r->id_reimbursement)
                            <tr wire:key="panel-{{ $r->id_reimbursement }}" class="bg-paper-soft">
                                <td colspan="{{ $sebagaiUtama ? 6 : 5 }}" class="px-4 py-4">
                                    <form wire:submit="{{ $aksi }}" class="flex flex-wrap items-start gap-3">
                                        <div class="min-w-64 flex-1">
                                            <label for="isian" class="label">{{ $aksi === 'tolak' ? 'Alasan penolakan' : 'Nomor bukti pencairan (transfer dilakukan di luar sistem)' }}</label>
                                            <input id="isian" type="text" wire:model="isian" class="input" maxlength="{{ $aksi === 'tolak' ? 1000 : 60 }}" autofocus>
                                            @error('isian') <p class="galat">{{ $message }}</p> @enderror
                                        </div>
                                        <div class="flex gap-2 pt-6">
                                            <button type="submit" class="{{ $aksi === 'tolak' ? 'btn-bahaya' : 'btn-gold' }}">{{ $aksi === 'tolak' ? 'Tolak pengajuan' : 'Simpan pencairan' }}</button>
                                            <button type="button" wire:click="tutupPanel" class="btn-ghost">Batal</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="{{ $sebagaiUtama ? 6 : 5 }}" class="td py-10 text-center text-navy-500">Tidak ada pengajuan reimbursement.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
