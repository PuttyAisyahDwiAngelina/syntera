// KF-023: mengurai teks hasil OCR invoice menjadi nomor invoice, tanggal, dan total.
// Fungsi murni (tanpa DOM) agar mudah diuji. Hasilnya hanya USULAN: pengguna wajib mengonfirmasi (AK-04).

const BULAN = {
    jan: 1, januari: 1, january: 1,
    feb: 2, februari: 2, february: 2, pebruari: 2,
    mar: 3, maret: 3, march: 3,
    apr: 4, april: 4,
    mei: 5, may: 5,
    jun: 6, juni: 6, june: 6,
    jul: 7, juli: 7, july: 7,
    agu: 8, agt: 8, agustus: 8, aug: 8, august: 8,
    sep: 9, sept: 9, september: 9,
    okt: 10, oktober: 10, oct: 10, october: 10,
    nov: 11, november: 11, nop: 11, nopember: 11,
    des: 12, desember: 12, dec: 12, december: 12,
};

const dua = (n) => String(n).padStart(2, '0');

function iso(tahun, bulan, hari) {
    let t = Number(tahun);
    if (t < 100) t += 2000;
    const b = Number(bulan);
    const h = Number(hari);

    if (t < 2000 || t > 2100 || b < 1 || b > 12 || h < 1 || h > 31) return null;

    const uji = new Date(Date.UTC(t, b - 1, h));
    if (uji.getUTCFullYear() !== t || uji.getUTCMonth() !== b - 1 || uji.getUTCDate() !== h) return null;

    return `${t}-${dua(b)}-${dua(h)}`;
}

/** Mengubah "1.500.000", "1,500,000", "1.500.000,00", "Rp 2.300.000" menjadi angka. */
export function parseNominal(teks) {
    let s = String(teks).replace(/rp\.?/gi, '').replace(/\s+/g, '').trim();
    if (!/^\d[\d.,]*$/.test(s)) return null;

    const titik = (s.match(/\./g) || []).length;
    const koma = (s.match(/,/g) || []).length;

    if (titik && koma) {
        // Pemisah desimal adalah yang paling akhir muncul.
        if (s.lastIndexOf(',') > s.lastIndexOf('.')) {
            s = s.replace(/\./g, '').replace(',', '.');
        } else {
            s = s.replace(/,/g, '');
        }
    } else if (titik || koma) {
        const pemisah = titik ? '.' : ',';
        const bagian = s.split(pemisah);
        const akhir = bagian[bagian.length - 1];
        // Tiga digit di belakang pemisah (atau banyak pemisah) = pemisah ribuan; selain itu desimal.
        if (bagian.length > 2 || akhir.length === 3) {
            s = bagian.join('');
        } else {
            s = bagian.join('.');
        }
    }

    const angka = Number(s);

    return Number.isFinite(angka) && angka > 0 ? angka : null;
}

export function cariTanggal(teks) {
    const kandidat = [];

    // 2026-11-10
    for (const m of teks.matchAll(/\b(20\d{2})[-/.](\d{1,2})[-/.](\d{1,2})\b/g)) {
        kandidat.push({ indeks: m.index, nilai: iso(m[1], m[2], m[3]) });
    }

    // 10/11/2026, 10-11-2026, 10.11.26
    for (const m of teks.matchAll(/\b(\d{1,2})[-/.](\d{1,2})[-/.](\d{4}|\d{2})\b/g)) {
        kandidat.push({ indeks: m.index, nilai: iso(m[3], m[2], m[1]) });
    }

    // 10 November 2026, 10 Nov 2026
    for (const m of teks.matchAll(/\b(\d{1,2})\s+([A-Za-z]{3,10})\.?,?\s+(\d{4})\b/g)) {
        const bulan = BULAN[m[2].toLowerCase()];
        if (bulan) kandidat.push({ indeks: m.index, nilai: iso(m[3], bulan, m[1]) });
    }

    return kandidat.filter((k) => k.nilai !== null).sort((a, b) => a.indeks - b.indeks);
}

export function cariNomorInvoice(teks) {
    const pola = [
        /(?:no\.?\s*(?:invoice|faktur|nota|kuitansi|kwitansi|inv)|invoice\s*(?:no\.?|number|#)|inv(?:oice)?\s*(?:no\.?|#))\s*[:#.\-]?\s*([A-Z0-9][A-Z0-9\-\/._]{2,})/i,
        /\b((?:INV|FKT|FAK|NT|KWT)[-\/.]?[A-Z0-9][A-Z0-9\-\/._]{2,})\b/i,
        /(?:invoice|faktur|kuitansi|kwitansi)\s*[:#]?\s*([A-Z0-9][A-Z0-9\-\/._]*\d[A-Z0-9\-\/._]*)/i,
    ];

    for (const p of pola) {
        const m = teks.match(p);
        if (m) return m[1].replace(/[.,;:]+$/, '').toUpperCase();
    }

    return null;
}

export function cariTotal(teks) {
    const baris = teks.split(/\r?\n/);
    const kataKunci = /(grand\s*total|total\s*(?:bayar|tagihan|pembayaran|akhir|invoice)?|jumlah\s*(?:bayar|tagihan|total)?|amount\s*due|balance\s*due|tagihan)/i;
    const polaAngka = /(?:rp\.?\s*)?(\d{1,3}(?:[.,]\d{3})+(?:[.,]\d{1,2})?|\d{4,})/gi;

    const angkaDiBaris = (b) => [...b.matchAll(polaAngka)].map((m) => parseNominal(m[0])).filter(Boolean);

    // Utamakan baris berkata kunci; pilih yang paling akhir (total biasanya di bagian bawah).
    let terpilih = null;
    baris.forEach((b, i) => {
        if (!kataKunci.test(b) || /sub\s*total/i.test(b)) return;
        const angka = angkaDiBaris(b).concat(angkaDiBaris(baris[i + 1] ?? ''));
        if (angka.length) terpilih = Math.max(...angka.slice(0, 2));
    });
    if (terpilih) return terpilih;

    // Cadangan: angka terbesar pada dokumen.
    const semua = baris.flatMap(angkaDiBaris);

    return semua.length ? Math.max(...semua) : null;
}

/** @returns {{no_invoice: string|null, tgl_invoice: string|null, total_invoice: number|null}} */
export function uraiInvoice(teks) {
    const tanggal = cariTanggal(teks);

    return {
        no_invoice: cariNomorInvoice(teks),
        tgl_invoice: tanggal.length ? tanggal[0].nilai : null,
        total_invoice: cariTotal(teks),
    };
}
