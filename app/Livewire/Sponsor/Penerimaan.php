<?php

namespace App\Livewire\Sponsor;

use App\Livewire\Concerns\MenanganiAturan;
use App\Models\Kegiatan;
use App\Models\PenerimaanDanaSponsor;
use App\Models\Sponsor;
use App\Services\SponsorService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Pencatatan dana sponsor (KF-040): kas yang diterima dicatat sebagai LIABILITAS "Dana Sponsor Diterima di Muka";
 * pendapatan baru diakui sesuai realisasi biaya kegiatan (KF-041, AB-10) dan terlihat pada tabel posisi di bawah.
 */
#[Title('Dana Sponsor')]
class Penerimaan extends Component
{
    use MenanganiAturan;

    public ?int $idSponsor = null;

    public bool $sponsorBaru = false;

    public string $namaSponsorBaru = '';

    public string $teleponSponsorBaru = '';

    public ?int $idKegiatan = null;

    public string $tglTerima = '';

    public string $jumlah = '';

    public string $noBukti = '';

    public string $keterangan = '';

    public function mount(): void
    {
        Gate::authorize('sebagai-utama');
        $this->tglTerima = now()->toDateString();
    }

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'idSponsor' => [$this->sponsorBaru ? 'nullable' : 'required', 'integer', 'exists:sponsor,id_sponsor'],
            'namaSponsorBaru' => [$this->sponsorBaru ? 'required' : 'nullable', 'string', 'max:150'],
            'teleponSponsorBaru' => ['nullable', 'string', 'max:20'],
            'idKegiatan' => ['required', 'integer', 'exists:kegiatan,id_kegiatan'],
            'tglTerima' => ['required', 'date', 'before_or_equal:today'],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:99999999999999'],
            'noBukti' => ['nullable', 'string', 'max:60'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'idSponsor' => 'sponsor', 'namaSponsorBaru' => 'nama sponsor', 'teleponSponsorBaru' => 'telepon',
            'idKegiatan' => 'kegiatan', 'tglTerima' => 'tanggal terima', 'jumlah' => 'jumlah', 'noBukti' => 'nomor bukti',
        ];
    }

    public function simpan(): void
    {
        $this->validate();

        $berhasil = $this->jalankan(function () {
            $layanan = app(SponsorService::class);
            $user = auth()->user();

            $idSponsor = $this->idSponsor;
            if ($this->sponsorBaru) {
                $idSponsor = $layanan->daftarkan($user, $this->namaSponsorBaru, null, [$this->teleponSponsorBaru])->id_sponsor;
            }

            $layanan->terima($user, [
                'id_sponsor' => $idSponsor,
                'id_kegiatan' => $this->idKegiatan,
                'tgl_terima' => $this->tglTerima,
                'jumlah_diterima' => $this->jumlah,
                'no_bukti_transfer' => $this->noBukti ?: null,
                'keterangan' => $this->keterangan ?: null,
            ]);
        });

        if ($berhasil) {
            $this->reset('idSponsor', 'sponsorBaru', 'namaSponsorBaru', 'teleponSponsorBaru', 'jumlah', 'noBukti', 'keterangan');
            $this->sukses('Dana sponsor dicatat sebagai liabilitas "Dana Sponsor Diterima di Muka".');
        }
    }

    public function render(SponsorService $sponsor): View
    {
        $posisi = Kegiatan::query()->whereHas('penerimaanDanaSponsor')->orderByDesc('tgl_mulai')->get()
            ->map(fn (Kegiatan $k) => ['kegiatan' => $k->nama_kegiatan, ...$sponsor->pengakuan($k)]);

        return view('livewire.sponsor.penerimaan', [
            'daftarSponsor' => Sponsor::query()->orderBy('nama_sponsor')->get(['id_sponsor', 'nama_sponsor']),
            'daftarKegiatan' => Kegiatan::query()->orderByDesc('tgl_mulai')->get(['id_kegiatan', 'nama_kegiatan']),
            'posisi' => $posisi,
            'terbaru' => PenerimaanDanaSponsor::query()->with(['sponsor:id_sponsor,nama_sponsor', 'kegiatan:id_kegiatan,nama_kegiatan'])
                ->latest('id_penerimaan')->limit(8)->get(),
        ]);
    }
}
