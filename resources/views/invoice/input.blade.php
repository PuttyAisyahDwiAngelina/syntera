<x-layouts.app title="Input Invoice (OCR)">
    <div class="mb-6">
        <h1 class="judul-halaman">Input Invoice dengan OCR</h1>
        <p class="mt-1 text-sm text-navy-500">Unggah invoice, periksa hasil bacaan, lalu simpan.</p>
    </div>

    <div x-data="invoiceOcr({
            pengeluaran: @js($pengeluaran),
            idAwal: @js($idAwal),
            urlVerifikasi: @js(route('invoice.verifikasi')),
            urlSimpan: @js(route('invoice.store')),
            urlCatat: @js(route('pengeluaran.catat')),
            csrf: @js(csrf_token()),
         })"
         class="grid gap-5 lg:grid-cols-2">

        {{-- Kolom kiri: pengeluaran dan berkas --}}
        <div class="space-y-5">
            <section class="kartu p-5">
                <h2 class="font-display text-lg font-bold">1. Pilih pengeluaran</h2>
                <div class="mt-3">
                    <label for="pengeluaran" class="label">Pengeluaran yang belum memiliki invoice valid</label>
                    <select id="pengeluaran" x-model="idPengeluaran" @change="reset(false); jadwalkanVerifikasi()" class="input">
                        <option value="">— Pilih pengeluaran —</option>
                        <template x-for="p in pengeluaran" :key="p.id">
                            <option :value="p.id" x-text="`${p.kegiatan} — ${p.vendor} — ${rupiah(p.total)}${p.invoice_tidak_valid ? ' (invoice tidak valid)' : ''}`"></option>
                        </template>
                    </select>
                    <div x-show="terpilih?.invoice_tidak_valid" x-cloak class="mt-3 rounded-lg border border-gold-300 bg-gold-100 p-3 text-xs" role="status">
                        <p class="font-semibold text-gold-700">Invoice sebelumnya berstatus tidak valid</p>
                        <p class="mt-1" x-text="terpilih?.alasan"></p>
                        <p class="mt-1">Unggah invoice yang benar di sini. Anda tidak perlu mencatat pengeluaran lagi; pilihan ini hilang setelah invoicenya valid.</p>
                    </div>
                    <p x-show="pengeluaran.length === 0" x-cloak class="mt-2 text-xs text-navy-500">
                        Semua pengeluaran sudah memiliki invoice yang valid.
                        <a href="{{ route('pengeluaran.catat') }}" class="font-semibold text-navy-700 underline">Catat pengeluaran baru</a>.
                    </p>
                </div>

                <dl x-show="terpilih" x-cloak class="mt-4 grid grid-cols-2 gap-3 rounded-lg bg-navy-50 p-3 text-sm">
                    <div><dt class="text-xs text-navy-500">Nilai pengeluaran</dt><dd class="font-display text-lg font-bold" x-text="rupiah(terpilih?.total)"></dd></div>
                    <div><dt class="text-xs text-navy-500">Rentang kegiatan</dt><dd class="font-semibold" x-text="terpilih ? `${terpilih.mulai} s.d. ${terpilih.selesai}` : ''"></dd></div>
                </dl>
            </section>

            <section class="kartu p-5">
                <h2 class="font-display text-lg font-bold">2. Unggah invoice</h2>
                <p class="mt-2 flex items-start gap-2 rounded-lg bg-navy-50 px-3 py-2 text-xs text-navy-700">
                    <x-ikon nama="pindai" class="mt-0.5 h-4 w-4 shrink-0 text-navy-800" />
                    <span>Dilengkapi fitur <strong class="font-semibold">OCR</strong>: data invoice terisi otomatis setelah berkas diunggah.</span>
                </p>
                <label for="berkas"
                       class="mt-3 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-navy-200 bg-paper-soft px-4 py-8 text-center transition hover:border-gold-500"
                       :class="{ 'opacity-50 pointer-events-none': !idPengeluaran }"
                       @dragover.prevent @drop.prevent="lepasBerkas($event)">
                    <x-ikon nama="unggah" class="h-8 w-8 text-gold-700" />
                    <span class="mt-2 text-sm font-semibold text-navy-800">Pilih berkas atau seret ke sini</span>
                    <span class="text-xs text-navy-500">JPG, PNG, atau PDF · maksimal 5 MB</span>
                    <input id="berkas" type="file" class="sr-only" accept="image/jpeg,image/png,application/pdf" :disabled="!idPengeluaran" @change="pilihBerkas($event)">
                </label>
                <p x-show="!idPengeluaran" x-cloak class="mt-2 text-xs text-navy-500">Pilih pengeluaran terlebih dahulu.</p>

                <div x-show="tahap === 'membaca'" x-cloak class="mt-4" role="status">
                    <div class="flex items-center justify-between text-sm"><span x-text="pesanProgres"></span><span class="font-semibold" x-text="progres + '%'"></span></div>
                    <div class="mt-1 h-2 overflow-hidden rounded-full bg-navy-50"><div class="h-full rounded-full bg-gold-500 transition-all" :style="`width:${progres}%`"></div></div>
                </div>

                <template x-if="pratinjau">
                    <img :src="pratinjau" alt="Pratinjau invoice" class="mt-4 max-h-96 w-full rounded-lg border border-navy-100 object-contain">
                </template>
                <p x-show="jenisBerkas === 'pdf' && !pratinjau" x-cloak class="mt-4 text-sm text-navy-500">Memproses halaman pertama PDF…</p>
            </section>
        </div>

        {{-- Kolom kanan: koreksi, verifikasi, simpan --}}
        <div class="space-y-5">
            <section class="kartu p-5">
                <h2 class="font-display text-lg font-bold">3. Periksa &amp; koreksi hasil pembacaan</h2>
                <p class="mt-1 text-xs text-navy-500" x-show="bisaDiedit" x-cloak>Periksa hasil bacaan dan koreksi bila ada yang salah.</p>
                <p class="mt-1 text-xs font-semibold text-gold-700" x-show="!bisaDiedit" x-cloak>Isian ini terbuka setelah invoice diunggah dan dibaca. Unggah invoice terlebih dahulu.</p>

                <div x-show="galat" x-cloak class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800" role="alert" x-text="galat"></div>

                <div class="mt-4 space-y-4">
                    <div>
                        <label for="no_invoice" class="label">Nomor invoice
                            <span x-show="usulan.no_invoice" x-cloak class="ml-1 rounded bg-gold-100 px-1.5 py-0.5 text-[10px] font-semibold text-gold-700">dari OCR</span></label>
                        <input id="no_invoice" type="text" x-model="form.no_invoice" @input="jadwalkanVerifikasi()" maxlength="60" class="input disabled:cursor-not-allowed disabled:bg-navy-50 disabled:opacity-70" :disabled="!bisaDiedit">
                        <p class="galat" x-show="galatField.no_invoice" x-cloak x-text="galatField.no_invoice?.[0]"></p>
                    </div>
                    <div>
                        <label for="tgl_invoice" class="label">Tanggal invoice
                            <span x-show="usulan.tgl_invoice" x-cloak class="ml-1 rounded bg-gold-100 px-1.5 py-0.5 text-[10px] font-semibold text-gold-700">dari OCR</span></label>
                        <input id="tgl_invoice" type="date" x-model="form.tgl_invoice" @input="jadwalkanVerifikasi()" class="input disabled:cursor-not-allowed disabled:bg-navy-50 disabled:opacity-70" :disabled="!bisaDiedit">
                        <p class="galat" x-show="galatField.tgl_invoice" x-cloak x-text="galatField.tgl_invoice?.[0]"></p>
                    </div>
                    <div>
                        <label for="total_invoice" class="label">Total invoice (Rp)
                            <span x-show="usulan.total_invoice" x-cloak class="ml-1 rounded bg-gold-100 px-1.5 py-0.5 text-[10px] font-semibold text-gold-700">dari OCR</span></label>
                        <input id="total_invoice" type="number" min="0" step="1" x-model="form.total_invoice" @input="jadwalkanVerifikasi()" class="input disabled:cursor-not-allowed disabled:bg-navy-50 disabled:opacity-70" :disabled="!bisaDiedit">
                        <p class="galat" x-show="galatField.total_invoice" x-cloak x-text="galatField.total_invoice?.[0]"></p>
                    </div>
                </div>

                <details class="mt-4 text-xs" x-show="teksOcr" x-cloak>
                    <summary class="cursor-pointer font-semibold text-navy-700">Lihat teks mentah hasil OCR</summary>
                    <pre class="mt-2 max-h-40 overflow-auto whitespace-pre-wrap rounded-lg bg-navy-50 p-3 text-navy-800" x-text="teksOcr"></pre>
                </details>
            </section>

            <section class="kartu p-5">
                <h2 class="font-display text-lg font-bold">4. Hasil verifikasi</h2>

                <p x-show="memeriksa" x-cloak class="mt-3 text-sm text-navy-500" role="status">Memeriksa ke server…</p>
                <p x-show="!hasil && !memeriksa" class="mt-3 text-sm text-navy-500">Lengkapi nomor, tanggal, dan total invoice untuk memulai verifikasi.</p>

                <ul x-show="hasil" x-cloak class="mt-3 space-y-2 text-sm">
                    <li class="flex items-start gap-2" :class="hasil?.duplikat ? 'text-red-700' : 'text-emerald-700'">
                        <span class="font-bold" x-text="hasil?.duplikat ? '✗' : '✓'"></span>
                        <span x-text="hasil?.duplikat ? 'Nomor invoice sudah tercatat untuk vendor ini (AB-05) — tidak dapat disimpan.' : 'Nomor invoice belum pernah tercatat untuk vendor ini (AB-05).'"></span>
                    </li>
                    <li x-show="hasil?.vendor_cocok !== null && hasil?.vendor_cocok !== undefined" class="flex items-start gap-2" :class="hasil?.vendor_cocok ? 'text-emerald-700' : 'text-red-700'">
                        <span class="font-bold" x-text="hasil?.vendor_cocok ? '✓' : '✗'"></span>
                        <span x-text="hasil?.vendor_cocok ? 'Nama vendor pada invoice cocok dengan pengeluaran.' : `Nama vendor pada invoice tidak cocok dengan vendor pengeluaran (${hasil?.vendor_pengeluaran}) — tidak dapat disimpan.`"></span>
                    </li>
                    <li x-show="hasil?.kegiatan_cocok !== null && hasil?.kegiatan_cocok !== undefined" class="flex items-start gap-2" :class="hasil?.kegiatan_cocok ? 'text-emerald-700' : 'text-red-700'">
                        <span class="font-bold" x-text="hasil?.kegiatan_cocok ? '✓' : '✗'"></span>
                        <span x-text="hasil?.kegiatan_cocok ? 'Kegiatan pada invoice cocok dengan pengeluaran.' : `Kegiatan pada invoice tidak cocok dengan kegiatan pengeluaran (${hasil?.kegiatan_pengeluaran}) — tidak dapat disimpan.`"></span>
                    </li>
                    <li class="flex items-start gap-2" :class="hasil?.total_cocok ? 'text-emerald-700' : 'text-gold-700'">
                        <span class="font-bold" x-text="hasil?.total_cocok ? '✓' : '!'"></span>
                        <span x-text="hasil?.total_cocok ? 'Total invoice cocok dengan nilai pengeluaran (AB-07).' : `Total tidak cocok dengan pengeluaran (${rupiah(hasil?.total_pengeluaran)}); invoice akan ditandai tidak valid (AB-07).`"></span>
                    </li>
                    <li class="flex items-start gap-2" :class="hasil?.tanggal_dalam_rentang ? 'text-emerald-700' : 'text-gold-700'">
                        <span class="font-bold" x-text="hasil?.tanggal_dalam_rentang ? '✓' : '!'"></span>
                        <span x-text="hasil?.tanggal_dalam_rentang ? 'Tanggal berada dalam rentang kegiatan (AB-06).' : 'Tanggal di luar rentang kegiatan; invoice akan ditandai tidak valid (AB-06).'"></span>
                    </li>
                </ul>

                <label class="mt-5 flex items-start gap-2 rounded-lg bg-navy-50 p-3 text-sm" :class="{ 'opacity-50': !hasil }">
                    <input type="checkbox" x-model="dikonfirmasi" :disabled="!hasil || !hasil.dapat_disimpan" class="mt-0.5 rounded border-navy-200 text-gold-500 focus:ring-gold-500">
                    <span>Saya telah memeriksa dan mengoreksi data di atas sesuai dokumen invoice asli.</span>
                </label>

                <div class="mt-4 flex flex-wrap justify-end gap-3">
                    <a :href="urlCatat" class="mr-auto self-center text-sm font-semibold text-navy-700 underline hover:text-gold-700">← Kembali ke Pencatatan Pengeluaran</a>
                    <button type="button" class="btn-ghost" @click="aturUlang()">Atur ulang</button>
                    <button type="button" class="btn-gold" :disabled="!dapatSimpan" @click="simpan()">
                        <span x-show="!menyimpan">Simpan Invoice</span><span x-show="menyimpan" x-cloak>Menyimpan…</span>
                    </button>
                </div>
            </section>

            <section x-show="tersimpan" x-cloak class="kartu border-emerald-200 bg-emerald-50 p-5" role="status">
                <p class="font-semibold text-emerald-800">Invoice tersimpan.</p>
                <p class="mt-1 text-sm text-emerald-800">
                    Status: <strong x-text="tersimpan?.status_verifikasi === 'valid' ? 'Valid' : 'Tidak valid'"></strong>
                    <span x-show="tersimpan?.alasan_tidak_valid" x-text="' — ' + tersimpan?.alasan_tidak_valid"></span>
                </p>
            </section>
        </div>
    </div>
</x-layouts.app>
