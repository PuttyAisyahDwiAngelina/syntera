<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\Merespons;
use App\Http\Requests\SimpanInvoiceRequest;
use App\Http\Requests\VerifikasiInvoiceRequest;
use App\Models\Pengeluaran;
use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    use Merespons;

    public function __construct(private readonly InvoiceService $invoice)
    {
    }

    /** Halaman /invoice/input: daftar pengeluaran yang belum memiliki invoice. */
    public function input(Request $request): View
    {
        $pengeluaran = Pengeluaran::query()
            ->belumBerinvoice()
            ->with(['kegiatan:id_kegiatan,nama_kegiatan,tgl_mulai,tgl_selesai', 'vendor:id_vendor,nama_vendor', 'invoice'])
            ->latest('id_pengeluaran')
            ->get()
            ->map(fn (Pengeluaran $p) => [
                'id' => $p->id_pengeluaran,
                'kegiatan' => $p->kegiatan->nama_kegiatan,
                'vendor' => $p->vendor->nama_vendor,
                'total' => (float) $p->total_pengeluaran,
                'mulai' => $p->kegiatan->tgl_mulai->toDateString(),
                'selesai' => $p->kegiatan->tgl_selesai->toDateString(),
                'invoice_tidak_valid' => $p->invoice !== null,
                'alasan' => $p->invoice?->alasan_tidak_valid,
            ])
            ->values();

        $awal = (int) $request->query('pengeluaran');

        return view('invoice.input', [
            'pengeluaran' => $pengeluaran,
            'idAwal' => $pengeluaran->contains('id', $awal) ? $awal : '',
        ]);
    }

    /**
     * Endpoint verifikasi untuk halaman input invoice: menerima data hasil OCR (Tesseract.js) yang sudah
     * dikoreksi pengguna dan mengembalikan hasil pemeriksaan AB-05/AB-06/AB-07 tanpa menyimpan apa pun.
     */
    public function verifikasi(VerifikasiInvoiceRequest $request): JsonResponse
    {
        return response()->json($this->invoice->verifikasi($request->validated()));
    }

    /** KF-022 / KF-024 / AK-04. */
    public function store(SimpanInvoiceRequest $request): JsonResponse|RedirectResponse
    {
        $disimpan = $this->invoice->simpan($request->user(), $request->validated(), $request->file('berkas'));

        $pesan = $disimpan->status_verifikasi->value === 'valid' ? 'Invoice tersimpan dan valid.' : 'Invoice tersimpan dengan status tidak valid.';

        // Setelah invoice tersimpan, pengguna diarahkan ke Pencatatan Pengeluaran; pesan ditampilkan di sana.
        if ($request->expectsJson()) {
            session()->flash('sukses', $pesan);
        }

        return $this->sukses(
            $pesan,
            [
                'id_invoice' => $disimpan->id_invoice,
                'status_verifikasi' => $disimpan->status_verifikasi->value,
                'alasan_tidak_valid' => $disimpan->alasan_tidak_valid,
            ],
            201
        );
    }
}
