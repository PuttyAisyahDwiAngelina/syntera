<?php

namespace App\Livewire\Rab;

use App\Enums\RabStatus;
use App\Livewire\Concerns\MenanganiAturan;
use App\Models\KategoriAnggaran;
use App\Models\Kegiatan;
use App\Models\PengajuanRab;
use App\Services\RabService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Menyusun RAB baru, mengubah draf, atau merevisi RAB "perlu revisi" menjadi versi baru (KF-010, KF-011, KF-012).
 * Seluruh aturan dijalankan ulang di RabService; halaman ini hanya antarmuka.
 */
#[Title('Susun RAB')]
class Susun extends Component
{
    use MenanganiAturan;

    public ?int $idRab = null;

    /** baru | ubah | revisi */
    public string $mode = 'baru';

    public ?int $idKegiatan = null;

    /** @var list<array{id_kategori:int|string|null,uraian:string,kuantitas:int|float|string,satuan:string,harga_satuan:int|float|string}> */
    public array $rincian = [];

    public function mount(?PengajuanRab $rab = null): void
    {
        if ($rab === null || ! $rab->exists) {
            Gate::authorize('create', PengajuanRab::class);
            $this->rincian = [$this->barisKosong()];

            return;
        }

        $this->idRab = $rab->id_rab;
        $this->idKegiatan = $rab->id_kegiatan;

        if ($rab->status === RabStatus::Draf) {
            Gate::authorize('ubah', $rab);
            $this->mode = 'ubah';
        } else {
            Gate::authorize('revisi', $rab);
            $this->mode = 'revisi';
        }

        $this->rincian = $rab->rincian->map(fn ($r) => [
            'id_kategori' => $r->id_kategori,
            'uraian' => $r->uraian,
            'kuantitas' => (float) $r->kuantitas,
            'satuan' => $r->satuan,
            'harga_satuan' => (float) $r->harga_satuan,
        ])->all();
    }

    /** @return array<string, string> */
    protected function barisKosong(): array
    {
        return ['id_kategori' => '', 'uraian' => '', 'kuantitas' => 1, 'satuan' => 'paket', 'harga_satuan' => ''];
    }

    public function tambahBaris(): void
    {
        if (count($this->rincian) < 100) {
            $this->rincian[] = $this->barisKosong();
        }
    }

    public function hapusBaris(int $indeks): void
    {
        if (count($this->rincian) > 1) {
            unset($this->rincian[$indeks]);
            $this->rincian = array_values($this->rincian);
        }
    }

    /** KF-010: total dihitung otomatis dari seluruh rincian. */
    #[Computed]
    public function total(): float
    {
        return round((float) collect($this->rincian)->sum(
            fn ($r) => (float) ($r['kuantitas'] ?: 0) * (float) ($r['harga_satuan'] ?: 0)
        ), 2);
    }

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        $aturan = [
            'rincian' => ['required', 'array', 'min:1', 'max:100'],
            'rincian.*.id_kategori' => ['required', 'integer', 'exists:kategori_anggaran,id_kategori'],
            'rincian.*.uraian' => ['required', 'string', 'max:200'],
            'rincian.*.kuantitas' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'rincian.*.satuan' => ['required', 'string', 'max:30'],
            'rincian.*.harga_satuan' => ['required', 'numeric', 'min:0', 'max:99999999999999'],
        ];

        if ($this->mode === 'baru') {
            $aturan['idKegiatan'] = ['required', 'integer', 'exists:kegiatan,id_kegiatan'];
        }

        return $aturan;
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'idKegiatan' => 'kegiatan',
            'rincian.*.id_kategori' => 'kategori',
            'rincian.*.uraian' => 'uraian',
            'rincian.*.kuantitas' => 'kuantitas',
            'rincian.*.satuan' => 'satuan',
            'rincian.*.harga_satuan' => 'harga satuan',
        ];
    }

    public function simpan(bool $ajukan = false): void
    {
        $this->validate();

        $berhasil = $this->jalankan(function () use ($ajukan) {
            $user = auth()->user();
            $service = app(RabService::class);

            $rab = match ($this->mode) {
                'baru' => $service->buat($user, (int) $this->idKegiatan, $this->rincian),
                'ubah' => $service->perbaruiDraf($user, PengajuanRab::findOrFail($this->idRab), $this->rincian),
                default => $service->revisi($user, PengajuanRab::findOrFail($this->idRab), $this->rincian),
            };

            if ($ajukan) {
                $service->ajukan($user, $rab);
            }

            session()->flash('sukses', $ajukan
                ? "RAB versi {$rab->versi} diajukan ke Utama."
                : "RAB versi {$rab->versi} disimpan sebagai draf.");
        });

        if ($berhasil) {
            $this->redirectRoute('rab.daftar', navigate: true);
        }
    }

    public function render(): View
    {
        return view('livewire.rab.susun', [
            'kategori' => KategoriAnggaran::query()->orderBy('kode_kategori')->get(['id_kategori', 'kode_kategori', 'nama_kategori']),
            'kegiatanTersedia' => $this->mode === 'baru'
                ? Kegiatan::aktif()->whereDoesntHave('pengajuanRab')->orderBy('tgl_mulai')->get(['id_kegiatan', 'nama_kegiatan', 'tgl_mulai'])
                : collect(),
            'kegiatanTerpilih' => $this->idKegiatan ? Kegiatan::find($this->idKegiatan) : null,
            'rabDasar' => $this->idRab ? PengajuanRab::find($this->idRab) : null,
        ]);
    }
}
