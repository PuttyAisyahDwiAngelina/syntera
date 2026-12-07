<?php

namespace App\Livewire\Rab;

use App\Enums\RabStatus;
use App\Livewire\Concerns\MenanganiAturan;
use App\Models\PengajuanRab;
use App\Services\RabService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Detail dan verifikasi RAB oleh Utama (KF-013, KF-014, KF-015). Tombol keputusan disembunyikan bila Policy menolak
 * (mis. pengaju = penyetuju, AB-03), tetapi keputusan akhir tetap ditegakkan di RabService.
 */
#[Title('Detail RAB')]
class Detail extends Component
{
    use MenanganiAturan;

    public PengajuanRab $rab;

    public string $catatan = '';

    public function mount(PengajuanRab $rab): void
    {
        Gate::authorize('view', $rab);
        $this->rab = $rab;
    }

    /** @return array<string, string> */
    public function getListeners(): array
    {
        $id = auth()->id();

        return [
            "echo-private:pengguna.{$id},.rab.status-berubah" => '$refresh',
            'echo-private:utama,.rab.status-berubah' => '$refresh',
        ];
    }

    /** @param  'setujui'|'tolak'|'kembalikan'  $keputusan */
    public function putuskan(string $keputusan): void
    {
        if ($keputusan !== 'setujui') {
            $this->validate(['catatan' => ['required', 'string', 'max:1000']], [
                'catatan.required' => 'Catatan wajib diisi saat meminta revisi RAB.',
            ]);
        }

        $berhasil = $this->jalankan(function () use ($keputusan) {
            app(RabService::class)->putuskan(auth()->user(), $this->rab, $keputusan, $this->catatan ?: null);
        });

        if ($berhasil) {
            $this->catatan = '';
            $this->rab->refresh();
            $this->sukses('Keputusan tersimpan: '.$this->rab->status->label().'.');
        } else {
            $this->rab->refresh();
        }
    }

    public function render(): View
    {
        $rab = $this->rab->fresh(['kegiatan', 'pengaju', 'penyetuju', 'rincian.kategori']);
        $izin = Gate::inspect('putuskan', $rab);

        return view('livewire.rab.detail', [
            'rab' => $rab,
            'total' => $rab->total_rab,
            'riwayat' => PengajuanRab::query()->where('id_kegiatan', $rab->id_kegiatan)->orderBy('versi')->get(),
            'dapatMemutuskan' => $izin->allowed(),
            'alasanTidakBisa' => $izin->denied() && $rab->status === RabStatus::Diajukan && auth()->user()->isUtama() ? $izin->message() : null,
        ]);
    }
}
