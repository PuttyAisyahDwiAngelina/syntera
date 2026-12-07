<?php

namespace App\Livewire\Master;

use App\Enums\TipeAkun;
use App\Livewire\Concerns\MenanganiAturan;
use App\Models\Akun;
use App\Services\MasterDataService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Daftar dan pengelolaan akun perkiraan (KF-050). Kode akun harus unik (AB-11).
 * Dipakai di halaman Laporan Keuangan (Utama) dan tab "Akun Perkiraan" pada halaman Kategori Anggaran.
 */
class DaftarAkun extends Component
{
    use MenanganiAturan;

    public bool $formTerbuka = false;

    public ?int $idSunting = null;

    public string $kode = '';

    public string $nama = '';

    public string $tipe = 'beban';

    public function mount(): void
    {
        Gate::authorize('kelola-master');
    }

    public function baru(): void
    {
        $this->resetForm();
        $this->formTerbuka = true;
    }

    public function sunting(int $id): void
    {
        $akun = Akun::findOrFail($id);

        $this->resetForm();
        $this->idSunting = $akun->id_akun;
        $this->kode = $akun->kode_akun;
        $this->nama = $akun->nama_akun;
        $this->tipe = $akun->tipe->value;
        $this->formTerbuka = true;
    }

    public function tutup(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('formTerbuka', 'idSunting', 'kode', 'nama');
        $this->tipe = 'beban';
        $this->resetValidation();
    }

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9._\-]+$/'],
            'nama' => ['required', 'string', 'max:120'],
            'tipe' => ['required', Rule::in(array_column(TipeAkun::cases(), 'value'))],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return ['kode.regex' => 'Kode hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.'];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return ['kode' => 'kode akun', 'nama' => 'nama akun', 'tipe' => 'tipe akun'];
    }

    public function simpan(): void
    {
        $this->validate();

        $berhasil = $this->jalankan(function () {
            app(MasterDataService::class)->simpanAkun(
                auth()->user(),
                $this->idSunting ? Akun::findOrFail($this->idSunting) : null,
                ['kode_akun' => $this->kode, 'nama_akun' => $this->nama, 'tipe' => $this->tipe]
            );
        });

        if ($berhasil) {
            $this->sukses($this->idSunting ? 'Akun diperbarui.' : 'Akun ditambahkan.');
            $this->resetForm();
        }
    }

    public function hapus(int $id): void
    {
        if ($this->jalankan(fn () => app(MasterDataService::class)->hapusAkun(auth()->user(), Akun::findOrFail($id)))) {
            $this->sukses('Akun dihapus.');
        }
    }

    public function render(): View
    {
        return view('livewire.master.daftar-akun', [
            'akun' => Akun::query()->orderBy('kode_akun')->get(),
            'pilihanTipe' => TipeAkun::cases(),
        ]);
    }
}
