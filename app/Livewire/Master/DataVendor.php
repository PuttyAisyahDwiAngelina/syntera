<?php

namespace App\Livewire\Master;

use App\Livewire\Concerns\MenanganiAturan;
use App\Models\Vendor;
use App\Services\MasterDataService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Data induk vendor beserta nomor telepon (atribut multivalued). */
#[Title('Vendor')]
class DataVendor extends Component
{
    use MenanganiAturan;

    #[Url(except: '')]
    public string $cari = '';

    public bool $formTerbuka = false;

    public ?int $idSunting = null;

    public string $nama = '';

    public string $alamat = '';

    /** @var list<string> */
    public array $telepon = [''];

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
        $v = Vendor::with('telepon')->findOrFail($id);

        $this->resetForm();
        $this->idSunting = $v->id_vendor;
        $this->nama = $v->nama_vendor;
        $this->alamat = (string) $v->alamat;
        $this->telepon = $v->telepon->pluck('no_telp')->all() ?: [''];
        $this->formTerbuka = true;
    }

    public function tutup(): void
    {
        $this->resetForm();
    }

    public function tambahTelepon(): void
    {
        if (count($this->telepon) < 10) {
            $this->telepon[] = '';
        }
    }

    public function hapusTelepon(int $indeks): void
    {
        unset($this->telepon[$indeks]);
        $this->telepon = array_values($this->telepon) ?: [''];
    }

    private function resetForm(): void
    {
        $this->reset('formTerbuka', 'idSunting', 'nama', 'alamat');
        $this->telepon = [''];
        $this->resetValidation();
    }

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'telepon' => ['array', 'max:10'],
            'telepon.*' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{5,20}$/'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return ['telepon.*.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, +, -, dan tanda kurung (5-20 karakter).'];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return ['nama' => 'nama vendor', 'telepon.*' => 'telepon'];
    }

    public function simpan(): void
    {
        $this->validate();

        $berhasil = $this->jalankan(function () {
            app(MasterDataService::class)->simpanVendor(
                auth()->user(),
                $this->idSunting ? Vendor::findOrFail($this->idSunting) : null,
                ['nama_vendor' => $this->nama, 'alamat' => $this->alamat, 'telepon' => $this->telepon]
            );
        });

        if ($berhasil) {
            $this->sukses($this->idSunting ? 'Vendor diperbarui.' : 'Vendor ditambahkan.');
            $this->resetForm();
        }
    }

    public function hapus(int $id): void
    {
        if ($this->jalankan(fn () => app(MasterDataService::class)->hapusVendor(auth()->user(), Vendor::findOrFail($id)))) {
            $this->sukses('Vendor dihapus.');
        }
    }

    public function render(): View
    {
        return view('livewire.master.data-vendor', [
            'daftar' => Vendor::query()
                ->with('telepon')
                ->withCount('pengeluaran')
                ->when($this->cari !== '', fn ($q) => $q->where('nama_vendor', 'like', '%'.$this->cari.'%'))
                ->orderBy('nama_vendor')
                ->get(),
        ]);
    }
}
