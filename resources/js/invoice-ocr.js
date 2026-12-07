import { uraiInvoice } from './ocr-parser';

/**
 * Halaman /invoice/input (KF-022, KF-023, KF-024, AK-04).
 * Alur: pilih pengeluaran -> unggah gambar/PDF -> Tesseract.js membaca di browser -> pengguna mengoreksi
 * -> pra-verifikasi ke server (tanpa menyimpan) -> konfirmasi -> simpan via Fetch.
 * Tidak ada data yang dikirim ke server sebelum pengguna menekan "Simpan".
 */
export default function invoiceOcr(konfigurasi) {
    return {
        pengeluaran: konfigurasi.pengeluaran,
        urlVerifikasi: konfigurasi.urlVerifikasi,
        urlSimpan: konfigurasi.urlSimpan,
        urlCatat: konfigurasi.urlCatat,
        csrf: konfigurasi.csrf,

        idPengeluaran: konfigurasi.idAwal ?? '',
        berkas: null,
        pratinjau: null,
        jenisBerkas: null,

        tahap: 'idle', // idle | membaca | selesai
        progres: 0,
        pesanProgres: '',
        teksOcr: '',
        usulan: { no_invoice: false, tgl_invoice: false, total_invoice: false },

        form: { no_invoice: '', tgl_invoice: '', total_invoice: '' },
        hasil: null,
        memeriksa: false,
        dikonfirmasi: false,
        menyimpan: false,
        galat: '',
        tersimpan: null,
        galatField: {},
        _timer: null,

        get terpilih() {
            return this.pengeluaran.find((p) => String(p.id) === String(this.idPengeluaran)) ?? null;
        },

        /** Isian hanya bisa diedit setelah berkas invoice diunggah dan selesai dibaca (OCR). */
        get bisaDiedit() {
            return Boolean(this.idPengeluaran && this.berkas && this.tahap === 'selesai');
        },

        get siapDikirim() {
            return Boolean(this.bisaDiedit && this.form.no_invoice && this.form.tgl_invoice && this.form.total_invoice);
        },

        get dapatSimpan() {
            return this.siapDikirim && this.dikonfirmasi && !this.menyimpan && this.hasil !== null && this.hasil.dapat_disimpan;
        },

        rupiah(nilai) {
            return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(nilai || 0));
        },

        async pilihBerkas(event) {
            const berkas = event.target.files[0];
            if (!berkas) return;
            await this.terimaBerkas(berkas);
        },

        async lepasBerkas(event) {
            const berkas = event.dataTransfer?.files?.[0];
            if (berkas) await this.terimaBerkas(berkas);
        },

        async terimaBerkas(berkas) {
            this.galat = '';
            this.tersimpan = null;

            const jenisDiizinkan = ['image/jpeg', 'image/png', 'application/pdf'];
            if (!jenisDiizinkan.includes(berkas.type)) {
                this.galat = 'Format berkas harus JPG, PNG, atau PDF.';
                return;
            }
            if (berkas.size > 5 * 1024 * 1024) {
                this.galat = 'Ukuran berkas maksimal 5 MB.';
                return;
            }

            this.berkas = berkas;
            this.jenisBerkas = berkas.type === 'application/pdf' ? 'pdf' : 'gambar';
            this.pratinjau = this.jenisBerkas === 'gambar' ? URL.createObjectURL(berkas) : null;
            this.dikonfirmasi = false;
            this.hasil = null;

            await this.baca();
        },

        /** Membaca dokumen dengan Tesseract.js sepenuhnya di browser (PDF dirender dulu dengan pdf.js). */
        async baca() {
            this.tahap = 'membaca';
            this.progres = 0;
            this.pesanProgres = 'Menyiapkan mesin OCR…';

            try {
                const sumber = this.jenisBerkas === 'pdf' ? await this.renderHalamanPdf(this.berkas) : this.berkas;
                const { createWorker } = await import('tesseract.js');

                const pekerja = await createWorker(['ind', 'eng'], 1, {
                    logger: (m) => {
                        if (m.status === 'recognizing text') {
                            this.progres = Math.round(m.progress * 100);
                            this.pesanProgres = 'Membaca teks…';
                        } else {
                            this.pesanProgres = 'Memuat data bahasa…';
                        }
                    },
                });

                const { data } = await pekerja.recognize(sumber);
                await pekerja.terminate();

                this.teksOcr = data.text ?? '';
                const hasilUrai = uraiInvoice(this.teksOcr);

                // Hasil OCR hanyalah usulan; pengguna tetap dapat mengoreksi setiap kolom.
                this.usulan = {
                    no_invoice: hasilUrai.no_invoice !== null,
                    tgl_invoice: hasilUrai.tgl_invoice !== null,
                    total_invoice: hasilUrai.total_invoice !== null,
                };
                this.form.no_invoice = hasilUrai.no_invoice ?? '';
                this.form.tgl_invoice = hasilUrai.tgl_invoice ?? '';
                this.form.total_invoice = hasilUrai.total_invoice ?? '';

                this.tahap = 'selesai';
                this.progres = 100;

                if (!this.usulan.no_invoice && !this.usulan.tgl_invoice && !this.usulan.total_invoice) {
                    this.galat = 'Teks tidak dapat dikenali dengan jelas. Isi kolom di bawah sesuai invoice yang diunggah.';
                }

                await this.verifikasi();
            } catch (e) {
                console.error(e);
                this.tahap = 'selesai';
                this.galat = 'Pembacaan OCR gagal (pastikan terhubung ke internet untuk memuat data bahasa). Isi kolom secara manual sesuai invoice yang diunggah.';
            }
        },

        async renderHalamanPdf(berkas) {
            const pdfjs = await import('pdfjs-dist');
            const pekerjaPdf = (await import('pdfjs-dist/build/pdf.worker.min.mjs?url')).default;
            pdfjs.GlobalWorkerOptions.workerSrc = pekerjaPdf;

            const dokumen = await pdfjs.getDocument({ data: await berkas.arrayBuffer() }).promise;
            const halaman = await dokumen.getPage(1);
            const viewport = halaman.getViewport({ scale: 2 });

            const kanvas = document.createElement('canvas');
            kanvas.width = viewport.width;
            kanvas.height = viewport.height;
            await halaman.render({ canvasContext: kanvas.getContext('2d'), viewport }).promise;

            this.pratinjau = kanvas.toDataURL('image/png');

            return kanvas;
        },

        jadwalkanVerifikasi() {
            this.dikonfirmasi = false;
            clearTimeout(this._timer);
            this._timer = setTimeout(() => this.verifikasi(), 500);
        },

        /** Pra-pemeriksaan di server (AB-05, AB-06, AB-07) tanpa menyimpan. */
        async verifikasi() {
            this.hasil = null;
            if (!this.siapDikirim) return;

            this.memeriksa = true;
            try {
                const respons = await fetch(this.urlVerifikasi, {
                    method: 'POST',
                    headers: this.header(),
                    body: JSON.stringify({ id_pengeluaran: this.idPengeluaran, ...this.form, teks_ocr: this.teksOcr || null }),
                });

                if (respons.ok) {
                    this.hasil = await respons.json();
                    this.galatField = {};
                } else if (respons.status === 422) {
                    this.galatField = (await respons.json()).errors ?? {};
                }
            } catch (e) {
                this.galat = 'Tidak dapat menghubungi server untuk verifikasi.';
            } finally {
                this.memeriksa = false;
            }
        },

        async simpan() {
            if (!this.dapatSimpan) return;

            this.menyimpan = true;
            this.galat = '';

            const data = new FormData();
            data.append('id_pengeluaran', this.idPengeluaran);
            data.append('no_invoice', this.form.no_invoice);
            data.append('tgl_invoice', this.form.tgl_invoice);
            data.append('total_invoice', this.form.total_invoice);
            data.append('teks_ocr', this.teksOcr);
            data.append('dikonfirmasi_pengguna', '1');
            data.append('berkas', this.berkas);

            try {
                const respons = await fetch(this.urlSimpan, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': this.csrf, 'X-Requested-With': 'XMLHttpRequest' },
                    body: data,
                });
                const isi = await respons.json();

                if (respons.ok) {
                    this.tersimpan = isi.data;
                    // Pengeluaran hanya hilang dari pilihan bila invoicenya VALID; bila tidak valid tetap bisa diinput ulang.
                    if (isi.data?.status_verifikasi === 'valid') {
                        this.pengeluaran = this.pengeluaran.filter((p) => String(p.id) !== String(this.idPengeluaran));
                        this.idPengeluaran = '';
                    } else {
                        this.pengeluaran = this.pengeluaran.map((p) => (String(p.id) === String(this.idPengeluaran)
                            ? { ...p, invoice_tidak_valid: true, alasan: isi.data?.alasan_tidak_valid ?? null }
                            : p));
                    }
                    this.reset(false);
                    // Setelah tersimpan, pindah ke halaman Pencatatan Pengeluaran (pesan sukses ikut tampil di sana).
                    if (window.Livewire?.navigate) {
                        window.Livewire.navigate(this.urlCatat);
                    } else {
                        window.location.href = this.urlCatat;
                    }
                } else {
                    this.galat = isi.pesan ?? Object.values(isi.errors ?? {}).flat()[0] ?? 'Invoice gagal disimpan.';
                    this.galatField = isi.errors ?? {};
                }
            } catch (e) {
                this.galat = 'Tidak dapat menghubungi server.';
            } finally {
                this.menyimpan = false;
            }
        },

        /** "Atur ulang": mengosongkan berkas dan isian di halaman ini; pengeluaran yang dipilih tetap. */
        aturUlang() {
            clearTimeout(this._timer);
            this.reset(false);
            this.galat = '';
            this.galatField = {};
            this.tersimpan = null;
            this.memeriksa = false;
            this.pesanProgres = '';
            const input = document.getElementById('berkas');
            if (input) input.value = '';
        },

        reset(hapusPilihan = true) {
            this.berkas = null;
            this.pratinjau = null;
            this.jenisBerkas = null;
            this.tahap = 'idle';
            this.progres = 0;
            this.teksOcr = '';
            this.form = { no_invoice: '', tgl_invoice: '', total_invoice: '' };
            this.usulan = { no_invoice: false, tgl_invoice: false, total_invoice: false };
            this.hasil = null;
            this.dikonfirmasi = false;
            if (hapusPilihan) this.idPengeluaran = '';
        },

        header() {
            return {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': this.csrf,
                'X-Requested-With': 'XMLHttpRequest',
            };
        },
    };
}
