<?php

namespace App\Livewire\Pengeluaran;

use App\Livewire\Concerns\MenanganiAturan;
use App\Models\Kegiatan;
use App\Models\Pengeluaran;
use App\Models\Vendor;
use App\Services\PengeluaranService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/** Pencatatan pengeluaran terhadap pos RAB disetujui (KF-020, AB-04). Pengeluaran ini kemudian dilengkapi invoice. */
#[Title('Catat Pengeluaran')]
class Catat extends Component
{
    use MenanganiAturan;
    use WithPagination;

    /** Jumlah baris "Pengeluaran terbaru saya" per halaman. */
    private const PER_HALAMAN = 8;

    public ?int $idKegiatan = null;

    public ?int $idVendor = null;

    public string $tglBayar = '';

    public string $deskripsi = '';

    /** @var list<array{no_rincian:int|string|null,jumlah:int|float|string}> */
    public array $alokasi = [];

    public function mount(): void
    {
        Gate::authorize('sebagai-cabang');

        $this->tglBayar = now()->toDateString();
        $this->alokasi = [$this->barisKosong()];
    }

    /** @return array<string, string> */
    protected function barisKosong(): array
    {
        return ['no_rincian' => '', 'jumlah' => ''];
    }

    public function updatedIdKegiatan(): void
    {
        $this->alokasi = [$this->barisKosong()];
        $this->resetValidation();
    }

    public function tambahBaris(): void
    {
        $this->alokasi[] = $this->barisKosong();
    }

    public function hapusBaris(int $indeks): void
    {
        if (count($this->alokasi) > 1) {
            unset($this->alokasi[$indeks]);
            $this->alokasi = array_values($this->alokasi);
        }
    }

    /** RAB disetujui kegiatan terpilih beserta sisa anggaran per kategori (AB-04). */
    #[Computed]
    public function pos(): array
    {
        if (! $this->idKegiatan) {
            return [];
        }

        $rab = Kegiatan::find($this->idKegiatan)?->rabDisetujui;

        if ($rab === null) {
            return [];
        }

        $rincian = $rab->rincian()->with('kategori')->get();

        return $rincian->map(function ($r) use ($rab) {
            return [
                'no_rincian' => $r->no_rincian,
                'label' => "{$r->no_rincian}. {$r->uraian} — {$r->kategori->nama_kategori}",
                'sisa_kategori' => round($rab->sisaPerKategori($r->id_kategori), 2),
            ];
        })->all();
    }

    /** Total pengeluaran = jumlah seluruh alokasi, sehingga keduanya selalu sama. */
    #[Computed]
    public function total(): float
    {
        return round((float) collect($this->alokasi)->sum(fn ($a) => (float) ($a['jumlah'] ?: 0)), 2);
    }

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'idKegiatan' => ['required', 'integer', 'exists:kegiatan,id_kegiatan'],
            'idVendor' => ['required', 'integer', 'exists:vendor,id_vendor'],
            'tglBayar' => ['required', 'date', 'before_or_equal:today'],
            'deskripsi' => ['required', 'string', 'max:255'],
            'alokasi' => ['required', 'array', 'min:1', 'max:50'],
            'alokasi.*.no_rincian' => ['required', 'integer', 'min:1'],
            'alokasi.*.jumlah' => ['required', 'numeric', 'gt:0', 'max:99999999999999'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'idKegiatan' => 'kegiatan',
            'idVendor' => 'vendor',
            'tglBayar' => 'tanggal bayar',
            'deskripsi' => 'deskripsi',
            'alokasi.*.no_rincian' => 'pos RAB',
            'alokasi.*.jumlah' => 'jumlah',
        ];
    }

    public function simpan(): void
    {
        $this->validate();

        $dicatat = null;

        $berhasil = $this->jalankan(function () use (&$dicatat) {
            $data = [
                'id_kegiatan' => $this->idKegiatan,
                'id_vendor' => $this->idVendor,
                'tgl_bayar' => $this->tglBayar,
                'total_pengeluaran' => $this->total,
                'deskripsi' => $this->deskripsi,
                'alokasi' => $this->alokasi,
            ];

            $layanan = app(PengeluaranService::class);
            $dicatat = $layanan->catat(auth()->user(), $data);
        });

        if ($berhasil) {
            // Alur: catat pengeluaran -> input invoice untuk pengeluaran ini.
            session()->flash('sukses', 'Pengeluaran dicatat. Lanjutkan dengan invoice-nya.');
            $this->redirectRoute('invoice.input', ['pengeluaran' => $dicatat->id_pengeluaran], navigate: true);
        }
    }

    public function render(): View
    {
        return view('livewire.pengeluaran.catat', [
            'kegiatan' => Kegiatan::query()
                ->whereHas('rabDisetujui')
                ->dapatBertransaksi()
                ->orderBy('tgl_mulai')->get(['id_kegiatan', 'nama_kegiatan']),
            'vendor' => Vendor::query()->orderBy('nama_vendor')->get(['id_vendor', 'nama_vendor']),
            'terbaru' => Pengeluaran::query()
                ->with(['kegiatan:id_kegiatan,nama_kegiatan', 'vendor:id_vendor,nama_vendor', 'invoice'])
                ->where('id_user', auth()->id())
                ->latest('id_pengeluaran')
                ->paginate(self::PER_HALAMAN),
        ]);
    }
}
