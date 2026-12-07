<?php

namespace App\Livewire\Master;

use App\Enums\TipeAkun;
use App\Livewire\Concerns\MenanganiAturan;
use App\Models\Akun;
use App\Models\KategoriAnggaran;
use App\Services\MasterDataService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Kategori anggaran (KF-051) dengan tab akun perkiraan (KF-050, komponen DaftarAkun).
 * Kode kategori harus unik di seluruh sistem (AB-11).
 */
#[Title('Kategori Anggaran')]
class Kategori extends Component
{
    use MenanganiAturan;

    /** kategori | akun */
    #[Url(except: 'kategori')]
    public string $tab = 'kategori';

    public bool $formTerbuka = false;

    public ?int $idSunting = null;

    public string $kode = '';

    public string $nama = '';

    public ?int $idAkun = null;

    public function mount(): void
    {
        Gate::authorize('kelola-master');
        $this->tab = $this->tab === 'akun' ? 'akun' : 'kategori';
    }

    public function pilihTab(string $tab): void
    {
        $this->tab = $tab === 'akun' ? 'akun' : 'kategori';
        $this->resetForm();
    }

    public function baru(): void
    {
        $this->resetForm();
        $this->formTerbuka = true;
    }

    public function sunting(int $id): void
    {
        $k = KategoriAnggaran::findOrFail($id);

        $this->resetForm();
        $this->idSunting = $k->id_kategori;
        $this->kode = $k->kode_kategori;
        $this->nama = $k->nama_kategori;
        $this->idAkun = $k->id_akun;
        $this->formTerbuka = true;
    }

    public function tutup(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('formTerbuka', 'idSunting', 'kode', 'nama', 'idAkun');
        $this->resetValidation();
    }

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9._\-]+$/'],
            'nama' => ['required', 'string', 'max:120'],
            'idAkun' => ['required', 'integer', 'exists:akun,id_akun'],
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
        return ['kode' => 'kode', 'nama' => 'nama', 'idAkun' => 'akun'];
    }

    public function simpan(): void
    {
        $this->validate();

        $berhasil = $this->jalankan(function () {
            app(MasterDataService::class)->simpanKategori(
                auth()->user(),
                $this->idSunting ? KategoriAnggaran::findOrFail($this->idSunting) : null,
                ['kode_kategori' => $this->kode, 'nama_kategori' => $this->nama, 'id_akun' => $this->idAkun]
            );
        });

        if ($berhasil) {
            $this->sukses($this->idSunting ? 'Perubahan disimpan.' : 'Kategori ditambahkan.');
            $this->resetForm();
        }
    }

    public function hapus(int $id): void
    {
        if ($this->jalankan(fn () => app(MasterDataService::class)->hapusKategori(auth()->user(), KategoriAnggaran::findOrFail($id)))) {
            $this->sukses('Kategori dihapus.');
        }
    }

    public function render(): View
    {
        return view('livewire.master.kategori', [
            'kategori' => KategoriAnggaran::query()->with('akun')->orderBy('kode_kategori')->get(),
            'akunBeban' => Akun::query()->where('tipe', TipeAkun::Beban->value)->orderBy('kode_akun')->get(['id_akun', 'kode_akun', 'nama_akun']),
        ]);
    }
}
