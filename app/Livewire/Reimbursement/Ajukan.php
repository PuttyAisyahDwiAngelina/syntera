<?php

namespace App\Livewire\Reimbursement;

use App\Livewire\Concerns\MenanganiAturan;
use App\Models\Kegiatan;
use App\Models\Reimbursement;
use App\Services\ReimbursementService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Pengajuan reimbursement oleh Cabang beserta rincian dan bukti pengeluaran (KF-030, AB-08). */
#[Title('Ajukan Reimbursement')]
class Ajukan extends Component
{
    use MenanganiAturan;
    use WithFileUploads;

    public ?int $idKegiatan = null;

    public string $namaBank = '';

    public string $noRekening = '';

    public string $atasNama = '';

    /** @var list<array{no_rincian:int|string|null,jumlah:int|float|string,keterangan:string,bukti:mixed}> */
    public array $detail = [];

    public function mount(): void
    {
        Gate::authorize('ajukan', Reimbursement::class);

        $this->atasNama = auth()->user()->nama_lengkap;
        $this->detail = [$this->barisKosong()];
    }

    /** @return array<string, mixed> */
    protected function barisKosong(): array
    {
        return ['no_rincian' => '', 'jumlah' => '', 'keterangan' => '', 'bukti' => null];
    }

    public function updatedIdKegiatan(): void
    {
        $this->detail = [$this->barisKosong()];
        $this->resetValidation();
    }

    public function tambahBaris(): void
    {
        $this->detail[] = $this->barisKosong();
    }

    public function hapusBaris(int $indeks): void
    {
        if (count($this->detail) > 1) {
            unset($this->detail[$indeks]);
            $this->detail = array_values($this->detail);
        }
    }

    /** Rincian RAB disetujui kegiatan terpilih. */
    #[Computed]
    public function rincian(): array
    {
        $rab = $this->idKegiatan ? Kegiatan::find($this->idKegiatan)?->rabDisetujui : null;

        return $rab === null ? [] : $rab->rincian()->with('kategori')->get()->map(fn ($r) => [
            'id_rab' => $r->id_rab,
            'no_rincian' => $r->no_rincian,
            'label' => "{$r->no_rincian}. {$r->uraian} — {$r->kategori->nama_kategori}",
        ])->all();
    }

    #[Computed]
    public function total(): float
    {
        return round((float) collect($this->detail)->sum(fn ($d) => (float) ($d['jumlah'] ?: 0)), 2);
    }

    /** AB-08: pengajuan aktif yang sedang berjalan pada kegiatan terpilih. */
    #[Computed]
    public function pengajuanAktif(): ?Reimbursement
    {
        return $this->idKegiatan ? Reimbursement::query()->where('id_kegiatan', $this->idKegiatan)->aktif()->first() : null;
    }

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'idKegiatan' => ['required', 'integer', 'exists:kegiatan,id_kegiatan'],
            'namaBank' => ['required', 'string', 'max:60'],
            'noRekening' => ['required', 'string', 'regex:/^[0-9]{5,30}$/'],
            'atasNama' => ['required', 'string', 'max:120'],
            'detail' => ['required', 'array', 'min:1', 'max:50'],
            'detail.*.no_rincian' => ['required', 'integer', 'min:1'],
            'detail.*.jumlah' => ['required', 'numeric', 'gt:0', 'max:99999999999999'],
            'detail.*.keterangan' => ['nullable', 'string', 'max:255'],
            'detail.*.bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'noRekening.regex' => 'Nomor rekening hanya boleh berisi angka (5-30 digit).',
            'detail.*.bukti.required' => 'Setiap rincian wajib melampirkan bukti pengeluaran.',
            'detail.*.bukti.mimes' => 'Bukti harus berformat JPG, PNG, atau PDF.',
            'detail.*.bukti.max' => 'Ukuran bukti maksimal 5 MB.',
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'idKegiatan' => 'kegiatan', 'namaBank' => 'nama bank', 'noRekening' => 'nomor rekening', 'atasNama' => 'atas nama',
            'detail.*.no_rincian' => 'pos RAB', 'detail.*.jumlah' => 'jumlah', 'detail.*.bukti' => 'bukti',
        ];
    }

    public function simpan(): void
    {
        $this->validate();

        $berhasil = $this->jalankan(function () {
            $idRab = collect($this->rincian)->first()['id_rab'] ?? null;

            app(ReimbursementService::class)->ajukan(auth()->user(), [
                'id_kegiatan' => $this->idKegiatan,
                'nama_bank' => $this->namaBank,
                'no_rekening' => $this->noRekening,
                'atas_nama' => $this->atasNama,
                'detail' => collect($this->detail)->map(fn ($d) => [
                    'id_rab' => $idRab,
                    'no_rincian' => (int) $d['no_rincian'],
                    'jumlah' => $d['jumlah'],
                    'keterangan' => $d['keterangan'] ?: null,
                    'bukti' => $d['bukti'],
                ])->all(),
            ]);

            session()->flash('sukses', 'Reimbursement diajukan. Pantau statusnya di halaman ini.');
        });

        if ($berhasil) {
            $this->redirectRoute('reimbursement.daftar', navigate: true);
        }
    }

    public function render(): View
    {
        return view('livewire.reimbursement.ajukan', [
            'kegiatan' => Kegiatan::dapatBertransaksi()->whereHas('rabDisetujui')->orderBy('tgl_mulai')->get(['id_kegiatan', 'nama_kegiatan']),
        ]);
    }
}
