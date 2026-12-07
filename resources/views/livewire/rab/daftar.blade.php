@use('App\Support\Format')

<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="judul-halaman">{{ $hanyaUtama ? 'Verifikasi RAB' : 'RAB Saya' }}</h1>
            <p class="mt-1 text-sm text-navy-500">{{ $hanyaUtama ? 'Periksa dan putuskan RAB.' : 'Pantau status RAB Anda.' }}</p>
        </div>
        @if (auth()->user()->isCabang())
            <a href="{{ route('rab.susun') }}" wire:navigate class="btn-gold"><x-ikon nama="tambah" class="h-4 w-4" /> Susun RAB Baru</a>
        @endif
    </div>

    <div class="kartu mb-4 grid gap-3 p-4 sm:grid-cols-2">
        <div>
            <label for="cari" class="label">Cari kegiatan</label>
            <input id="cari" type="search" wire:model.live.debounce.400ms="cari" class="input" placeholder="Nama kegiatan…">
        </div>
        <div>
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
                    <th class="th">Versi</th>
                    <th class="th text-right">Total RAB</th>
                    <th class="th">Pengaju</th>
                    <th class="th">Diajukan</th>
                    <th class="th">Status</th>
                    @if (! $hanyaUtama) <th class="th"></th> @endif
                </tr></thead>
                <tbody class="divide-y divide-navy-100">
                    @forelse ($daftar as $rab)
                        <tr wire:key="rab-{{ $rab->id_rab }}" @class(['align-top', 'hover:bg-paper-soft' => $diperiksa !== $rab->id_rab, 'bg-navy-100/70 shadow-[inset_4px_0_0_0_var(--color-navy-800)]' => $diperiksa === $rab->id_rab])>
                            <td class="td">
                                <button type="button" wire:click="periksa({{ $rab->id_rab }})" class="group flex items-start gap-2 text-left font-semibold hover:text-navy-700" aria-expanded="{{ $diperiksa === $rab->id_rab ? 'true' : 'false' }}">
                                    <svg class="mt-1 h-3.5 w-3.5 shrink-0 text-navy-500 transition {{ $diperiksa === $rab->id_rab ? 'rotate-90' : '' }}" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M7 4l6 6-6 6V4z"/></svg>
                                    <span class="underline decoration-navy-200 decoration-dotted underline-offset-4 group-hover:decoration-navy-500">{{ $rab->kegiatan->nama_kegiatan }}</span>
                                </button>
                            </td>
                            <td class="td">v{{ $rab->versi }}</td>
                            <td class="td text-right tabular-nums">{{ Format::rupiah($rab->ringkasanTotal?->total_rab) }}</td>
                            <td class="td">{{ $rab->pengaju->nama_lengkap }}</td>
                            <td class="td text-xs text-navy-500">{{ Format::tanggal($rab->tgl_diajukan) }}</td>
                            <td class="td">
                                <x-status-badge :status="$rab->status_tampil" />
                                @if ($rab->kegiatanDibatalkan())
                                    <span class="mt-1 block text-xs text-navy-500">Kegiatan dibatalkan</span>
                                @endif
                            </td>
                            @if (! $hanyaUtama)
                            <td class="td text-right whitespace-nowrap">
                                @can('ubah', $rab)
                                    <a href="{{ route('rab.ubah', $rab) }}" wire:navigate class="btn-ghost btn-kecil">Ubah</a>
                                @endcan
                                @can('revisi', $rab)
                                    <a href="{{ route('rab.ubah', $rab) }}" wire:navigate class="btn-gold btn-kecil">Revisi</a>
                                @endcan
                            </td>
                            @endif
                        </tr>

                        @if ($diperiksa === $rab->id_rab && $rabDiperiksa)
                            <tr wire:key="rincian-{{ $rab->id_rab }}" class="bg-navy-50 shadow-[inset_4px_0_0_0_var(--color-navy-800)]">
                                <td colspan="{{ $hanyaUtama ? 6 : 7 }}" class="border-b-2 border-navy-200 px-4 py-5 sm:px-8">
                                    <p class="mb-3 inline-flex items-center gap-2 rounded-full bg-navy-800 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-white">Rincian RAB</p>

                                    @if ($rabDiperiksa->kegiatanDibatalkan())
                                        <div class="mb-3 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">
                                            <p class="font-semibold">Kegiatan ini dibatalkan</p>
                                            <p class="mt-0.5">RAB dihentikan: tidak dapat direvisi, diajukan, atau diputuskan. Data tetap tersimpan sebagai arsip.</p>
                                        </div>
                                    @endif

                                    <div class="grid gap-5 rounded-xl border border-navy-200 bg-white p-5 shadow-sm lg:grid-cols-3">
                                        <div class="space-y-4 text-sm lg:col-span-1">
                                            <dl class="space-y-3">
                                                <div><dt class="text-xs font-semibold uppercase tracking-wide text-navy-500">Kegiatan</dt><dd class="font-semibold">{{ $rabDiperiksa->kegiatan->nama_kegiatan }}</dd></div>
                                                <div><dt class="text-xs font-semibold uppercase tracking-wide text-navy-500">Pengaju</dt><dd>{{ $rabDiperiksa->pengaju->nama_lengkap }}@if ($rabDiperiksa->tgl_diajukan) · {{ Format::tanggal($rabDiperiksa->tgl_diajukan) }}@endif</dd></div>
                                                <div><dt class="text-xs font-semibold uppercase tracking-wide text-navy-500">Total RAB</dt><dd class="font-display text-lg font-extrabold">{{ Format::rupiah($rabDiperiksa->total_rab) }}</dd></div>
                                            </dl>

                                            @if ($rabDiperiksa->catatan_utama)
                                                <div class="rounded-lg border border-gold-300 bg-gold-100 p-3">
                                                    <p class="text-xs font-semibold uppercase tracking-wide text-gold-700">Catatan dari Utama</p>
                                                    <p class="mt-1">{{ $rabDiperiksa->catatan_utama }}</p>
                                                </div>
                                            @endif

                                            <div>
                                                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-navy-500">Riwayat versi</p>
                                                <ol class="space-y-1.5">
                                                    @foreach ($riwayat as $versi)
                                                        <li @class(['flex items-center justify-between rounded-lg border px-3 py-1.5', 'border-navy-800 bg-navy-50' => $versi->id_rab === $rabDiperiksa->id_rab, 'border-navy-100' => $versi->id_rab !== $rabDiperiksa->id_rab])>
                                                            <span class="font-semibold">Versi {{ $versi->versi }}</span>
                                                            <x-status-badge :status="$versi->status_tampil" />
                                                        </li>
                                                    @endforeach
                                                </ol>
                                            </div>
                                        </div>

                                        <div class="lg:col-span-2">
                                            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-navy-500">Pos anggaran</p>
                                            <div class="overflow-x-auto rounded-lg border border-navy-100">
                                                <table class="min-w-full divide-y divide-navy-100 text-sm">
                                                    <thead class="bg-navy-50"><tr>
                                                        <th class="th">Kategori</th><th class="th">Uraian</th><th class="th text-right">Kuantitas</th><th class="th text-right">Harga satuan</th><th class="th text-right">Subtotal</th>
                                                    </tr></thead>
                                                    <tbody class="divide-y divide-navy-100">
                                                        @foreach ($rabDiperiksa->rincian as $r)
                                                            <tr wire:key="rr-{{ $rab->id_rab }}-{{ $r->no_rincian }}">
                                                                <td class="td">{{ $r->kategori->nama_kategori }}</td>
                                                                <td class="td">{{ $r->uraian }}</td>
                                                                <td class="td whitespace-nowrap text-right tabular-nums">{{ rtrim(rtrim(number_format((float) $r->kuantitas, 2, ',', '.'), '0'), ',') }} {{ $r->satuan }}</td>
                                                                <td class="td whitespace-nowrap text-right tabular-nums">{{ Format::rupiah($r->harga_satuan) }}</td>
                                                                <td class="td whitespace-nowrap text-right font-semibold tabular-nums">{{ Format::rupiah($r->subtotal) }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                    <tfoot>
                                                        <tr class="bg-navy-950 text-white">
                                                            <td colspan="4" class="px-4 py-2.5 text-right text-xs font-semibold uppercase tracking-wide">Total RAB</td>
                                                            <td class="whitespace-nowrap px-4 py-2.5 text-right font-display font-bold text-gold-300 tabular-nums">{{ Format::rupiah($rabDiperiksa->total_rab) }}</td>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            </div>

                                            @if ($rabDiperiksa->status === \App\Enums\RabStatus::Diajukan && auth()->user()->isUtama())
                                                @if ($dapatMemutuskan)
                                                    <div class="mt-4">
                                                        <label for="catatan-{{ $rab->id_rab }}" class="label">Catatan <span class="font-normal text-navy-500">(wajib untuk revisi)</span></label>
                                                        <textarea id="catatan-{{ $rab->id_rab }}" wire:model="catatan" rows="2" class="input" maxlength="1000" placeholder="Saran perbaikan untuk Cabang…"></textarea>
                                                        @error('catatan') <p class="galat">{{ $message }}</p> @enderror
                                                    </div>
                                                    <div class="mt-3 flex flex-wrap items-center justify-end gap-2">
                                                        <p class="mr-auto text-xs text-navy-500">Pastikan rincian sudah sesuai sebelum memutuskan.</p>
                                                        <button type="button" wire:click="putuskan({{ $rab->id_rab }}, 'kembalikan')" class="btn-gold" wire:loading.attr="disabled" wire:target="putuskan">Revisi</button>
                                                        <button type="button" wire:click="putuskan({{ $rab->id_rab }}, 'setujui')" wire:confirm="Setujui RAB ini? RAB yang disetujui terkunci dan tidak dapat diubah." class="btn-navy" wire:loading.attr="disabled" wire:target="putuskan"><x-ikon nama="centang" class="h-4 w-4" /> Setujui</button>
                                                    </div>
                                                @else
                                                    <div class="mt-4 rounded-lg border border-gold-300 bg-gold-100 p-3 text-sm" role="alert">
                                                        <p class="font-semibold text-gold-700">Anda tidak dapat memutuskan RAB ini</p>
                                                        <p class="mt-1">{{ $alasanTidakBisa }}</p>
                                                    </div>
                                                @endif
                                            @endif

                                            <p class="mt-3 text-right text-xs"><a href="{{ route('rab.detail', $rab) }}" wire:navigate class="font-semibold text-navy-700 underline hover:text-gold-700">Buka halaman penuh</a></p>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="{{ $hanyaUtama ? 6 : 7 }}" class="td py-10 text-center text-navy-500">Tidak ada RAB yang cocok dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($daftar->hasPages())
            <div class="flex items-center justify-between border-t border-navy-100 px-4 py-3">
                <button type="button" wire:click="previousPage" @disabled($daftar->onFirstPage()) class="btn-ghost btn-kecil">← Sebelumnya</button>
                <span class="text-xs text-navy-500">Halaman {{ $daftar->currentPage() }}</span>
                <button type="button" wire:click="nextPage" @disabled(! $daftar->hasMorePages()) class="btn-ghost btn-kecil">Berikutnya →</button>
            </div>
        @endif
    </div>
</div>
