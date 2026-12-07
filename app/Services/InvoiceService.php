<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Exceptions\AturanBisnisException;
use App\Models\Invoice;
use App\Models\Pengeluaran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Input invoice dengan OCR di sisi klien (Tesseract.js): klien membaca nominal, nomor, dan tanggal,
 * pengguna mengoreksi, lalu data TERVERIFIKASI dikirim ke sini (KF-023, KF-024, AK-04).
 */
class InvoiceService
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    /** Menyeragamkan nomor invoice agar "inv-001 " dan "INV-001" dikenali sebagai nomor yang sama. */
    public function normalisasiNomor(string $nomor): string
    {
        return mb_strtoupper(trim((string) preg_replace('/\s+/', ' ', $nomor)));
    }

    /**
     * Pra-pemeriksaan tanpa menyimpan, dipakai halaman input invoice setelah pengguna mengoreksi hasil OCR.
     *
     * @param  array{id_pengeluaran:int,no_invoice:string,tgl_invoice:string,total_invoice:float|int|string}  $data
     * @return array<string, mixed>
     */
    public function verifikasi(array $data): array
    {
        $pengeluaran = Pengeluaran::query()->with(['kegiatan', 'vendor'])->findOrFail($data['id_pengeluaran']);
        $kegiatan = $pengeluaran->kegiatan;
        $tanggal = Carbon::parse($data['tgl_invoice'])->startOfDay();

        // Invoice tidak valid milik pengeluaran ini akan digantikan, jadi tidak dihitung sebagai duplikat.
        $duplikat = Invoice::query()
            ->where('id_vendor', $pengeluaran->id_vendor)
            ->where('no_invoice', $this->normalisasiNomor($data['no_invoice']))
            ->where('id_pengeluaran', '!=', $pengeluaran->id_pengeluaran)
            ->exists();

        $kecocokan = $this->periksaKecocokan($pengeluaran, $data['teks_ocr'] ?? null);

        $totalCocok = round((float) $data['total_invoice'], 2) === round((float) $pengeluaran->total_pengeluaran, 2);
        $tanggalDalamRentang = $tanggal->betweenIncluded($kegiatan->tgl_mulai->startOfDay(), $kegiatan->tgl_selesai->startOfDay());

        $pesan = [];
        if ($duplikat) {
            $pesan[] = 'Nomor invoice ini sudah tercatat untuk vendor yang sama (AB-05).';
        }
        foreach ($kecocokan['pesan'] as $p) {
            $pesan[] = $p;
        }
        if (! $totalCocok) {
            $pesan[] = 'Total invoice tidak cocok dengan nilai pengeluaran (AB-07).';
        }
        if (! $tanggalDalamRentang) {
            $pesan[] = 'Tanggal invoice di luar rentang pelaksanaan kegiatan (AB-06).';
        }

        return [
            'duplikat' => $duplikat,
            'total_cocok' => $totalCocok,
            'tanggal_dalam_rentang' => $tanggalDalamRentang,
            'vendor_cocok' => $kecocokan['vendor'],
            'kegiatan_cocok' => $kecocokan['kegiatan'],
            'vendor_pengeluaran' => $pengeluaran->vendor?->nama_vendor,
            'kegiatan_pengeluaran' => $kegiatan->nama_kegiatan,
            'valid' => ! $duplikat && $totalCocok && $tanggalDalamRentang && $kecocokan['vendor'] !== false && $kecocokan['kegiatan'] !== false,
            // Invoice milik vendor/kegiatan lain tidak diterima sama sekali; total/tanggal berbeda tetap boleh disimpan (Tidak Valid).
            'dapat_disimpan' => ! $duplikat && $kecocokan['vendor'] !== false && $kecocokan['kegiatan'] !== false,
            'pesan' => $pesan,
            'total_pengeluaran' => (float) $pengeluaran->total_pengeluaran,
            'rentang_kegiatan' => [
                'mulai' => $kegiatan->tgl_mulai->toDateString(),
                'selesai' => $kegiatan->tgl_selesai->toDateString(),
            ],
        ];
    }

    /**
     * @param  array{id_pengeluaran:int,no_invoice:string,tgl_invoice:string,total_invoice:float|int|string,teks_ocr?:?string,dikonfirmasi_pengguna?:mixed}  $data
     */
    public function simpan(User $user, array $data, ?UploadedFile $berkas = null): Invoice
    {
        Gate::forUser($user)->authorize('sebagai-cabang');

        // AK-04: tidak ada invoice yang tersimpan tanpa konfirmasi manual pengguna.
        if (! filter_var($data['dikonfirmasi_pengguna'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            throw new AturanBisnisException('Hasil pembacaan OCR wajib dikonfirmasi atau dikoreksi pengguna sebelum disimpan (AK-04).', 'AK-04');
        }

        $pathBerkas = null;

        try {
            $berkasDihapusSetelahSimpan = null;

            $hasil = DB::transaction(function () use ($user, $data, $berkas, &$pathBerkas, &$berkasDihapusSetelahSimpan) {
                $pengeluaran = Pengeluaran::query()->lockForUpdate()->findOrFail($data['id_pengeluaran']);

                $lama = Invoice::query()->where('id_pengeluaran', $pengeluaran->id_pengeluaran)->lockForUpdate()->first();

                if ($lama !== null && $lama->status_verifikasi === InvoiceStatus::Valid) {
                    throw new AturanBisnisException('Pengeluaran ini sudah memiliki invoice yang valid.', 'KF-022');
                }

                $pengeluaran->loadMissing(['kegiatan', 'vendor']);
                $kecocokan = $this->periksaKecocokan($pengeluaran, $data['teks_ocr'] ?? null);
                if ($kecocokan['pesan'] !== []) {
                    throw new AturanBisnisException(implode(' ', $kecocokan['pesan']), 'KF-024');
                }

                $nomor = $this->normalisasiNomor($data['no_invoice']);

                $duplikat = Invoice::query()->where('id_vendor', $pengeluaran->id_vendor)->where('no_invoice', $nomor)
                    ->when($lama, fn ($q) => $q->where('id_invoice', '!=', $lama->id_invoice))->exists();

                if ($duplikat) {
                    throw new AturanBisnisException('Nomor invoice ini sudah tercatat untuk vendor yang sama (AB-05).', 'AB-05');
                }

                if ($berkas !== null) {
                    $pathBerkas = $berkas->store('invoice/'.now()->format('Y/m'), 'local');
                }

                $isi = [
                    'id_pengeluaran' => $pengeluaran->id_pengeluaran,
                    'id_vendor' => $pengeluaran->id_vendor,
                    'id_user' => $user->id_user,
                    'no_invoice' => $nomor,
                    'tgl_invoice' => $data['tgl_invoice'],
                    'total_invoice' => $data['total_invoice'],
                    'path_file' => $pathBerkas,
                    'teks_ocr' => $data['teks_ocr'] ?? null,
                    'dikonfirmasi_pengguna' => true,
                    'tgl_dikonfirmasi' => now(),
                ];

                // Status valid/tidak valid (AB-06, AB-07) ditetapkan oleh Invoice::terapkanAturanBisnis().
                // Invoice tidak valid sebelumnya digantikan (satu pengeluaran = satu invoice), tanpa mencatat pengeluaran ulang.
                if ($lama !== null) {
                    $dataLama = ['no_invoice' => $lama->no_invoice, 'total_invoice' => $lama->total_invoice, 'status_verifikasi' => $lama->status_verifikasi->value];
                    $berkasLama = $lama->path_file;
                    $lama->fill($isi)->save();
                    $invoice = $lama;
                    if ($berkasLama !== null && $berkasLama !== $pathBerkas) {
                        $berkasDihapusSetelahSimpan = $berkasLama;
                    }
                } else {
                    $dataLama = null;
                    $invoice = Invoice::create($isi);
                }

                $pengeluaran->update(['invoice_diterima' => true, 'tgl_invoice_diterima' => now()->toDateString()]);

                $this->audit->catat($user, $dataLama !== null ? 'invoice.diinput_ulang' : 'invoice.disimpan', $invoice, $dataLama, [
                    'no_invoice' => $invoice->no_invoice,
                    'total_invoice' => $invoice->total_invoice,
                    'status_verifikasi' => $invoice->status_verifikasi->value,
                ], $invoice->alasan_tidak_valid);

                return $invoice->refresh();
            });

            // Berkas invoice lama yang digantikan dihapus setelah transaksi berhasil.
            $this->hapusBerkas($berkasDihapusSetelahSimpan);

            return $hasil;
        } catch (UniqueConstraintViolationException) {
            // Balapan yang lolos dari cek di atas ditangkap oleh unique index uq_invoice_vendor_nomor.
            $this->hapusBerkas($pathBerkas);

            throw new AturanBisnisException('Nomor invoice ini sudah tercatat untuk vendor yang sama (AB-05).', 'AB-05');
        } catch (Throwable $e) {
            $this->hapusBerkas($pathBerkas);

            throw $e;
        }
    }

    /**
     * Mencocokkan nama vendor dan nama kegiatan pada teks hasil OCR dengan data pengeluaran. Hanya diperiksa bila teks
     * OCR tersedia (isian manual tanpa berkas tidak dapat dicek). Invoice milik vendor/kegiatan lain tidak diterima.
     *
     * @return array{vendor:?bool,kegiatan:?bool,pesan:list<string>}
     */
    public function periksaKecocokan(Pengeluaran $pengeluaran, ?string $teksOcr): array
    {
        $hasil = ['vendor' => null, 'kegiatan' => null, 'pesan' => []];

        if ($teksOcr === null || trim($teksOcr) === '') {
            return $hasil;
        }

        $vendor = $pengeluaran->vendor?->nama_vendor;
        if ($vendor !== null && $vendor !== '') {
            $hasil['vendor'] = $this->namaAdaDalamTeks($vendor, $teksOcr);
            if ($hasil['vendor'] === false) {
                $hasil['pesan'][] = "Nama vendor pada invoice tidak cocok dengan vendor pengeluaran ({$vendor}).";
            }
        }

        // Kegiatan hanya dibandingkan bila invoice mencantumkan baris "Kegiatan: ...".
        if (preg_match('/kegiatan\s*[:\-]\s*([^\r\n]+)/iu', $teksOcr, $m)) {
            $namaKegiatan = $pengeluaran->kegiatan->nama_kegiatan;
            $hasil['kegiatan'] = $this->namaAdaDalamTeks($namaKegiatan, $m[1]);
            if ($hasil['kegiatan'] === false) {
                $hasil['pesan'][] = "Kegiatan pada invoice (".trim($m[1]).") tidak cocok dengan kegiatan pengeluaran ({$namaKegiatan}).";
            }
        }

        return $hasil;
    }

    /** Nama dianggap ada bila sedikitnya dua pertiga kata penting (selain PT/CV/UD) ditemukan pada teks, tahan salah baca OCR kecil. */
    private function namaAdaDalamTeks(string $nama, string $teks): bool
    {
        $bersih = fn (string $s): string => preg_replace('/[^a-z0-9 ]+/u', ' ', mb_strtolower($s));
        $teksBersih = $bersih($teks);
        $teksRapat = str_replace(' ', '', $teksBersih);

        $kata = array_values(array_filter(
            preg_split('/\s+/', trim($bersih($nama))) ?: [],
            fn (string $k) => mb_strlen($k) >= 3 && ! in_array($k, ['pt', 'cv', 'ud', 'pd', 'tbk'], true)
        ));

        if ($kata === []) {
            return true;
        }

        $ditemukan = count(array_filter($kata, fn (string $k) => str_contains($teksBersih, $k) || str_contains($teksRapat, $k)));

        return $ditemukan / count($kata) >= 0.66;
    }

    private function hapusBerkas(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }
    }
}
