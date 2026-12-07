<?php

namespace App\Events;

use App\Models\PengajuanRab;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * KB-02: Cabang mengetahui perubahan status RAB tanpa bertanya ke Utama; Utama diberi tahu saat ada pengajuan baru.
 * Hanya berisi nilai skalar agar aman diserialisasi ke antrean. Dikirim setelah transaksi commit.
 */
class StatusRabBerubah implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public int $idRab,
        public int $idKegiatan,
        public int $idPengaju,
        public string $namaKegiatan,
        public int $versi,
        public string $status,
        public string $labelStatus,
    ) {
    }

    public static function dari(PengajuanRab $rab): self
    {
        $rab->loadMissing('kegiatan');

        return new self(
            $rab->id_rab,
            $rab->id_kegiatan,
            $rab->id_user,
            $rab->kegiatan->nama_kegiatan,
            $rab->versi,
            $rab->status->value,
            $rab->status->label(),
        );
    }

    /** @return array<int, Channel> */
    public function broadcastOn(): array
    {
        $saluran = [new PrivateChannel('pengguna.'.$this->idPengaju)];

        if ($this->status === 'diajukan') {
            $saluran[] = new PrivateChannel('utama');
        }

        return $saluran;
    }

    public function broadcastAs(): string
    {
        return 'rab.status-berubah';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'id_rab' => $this->idRab,
            'id_kegiatan' => $this->idKegiatan,
            'kegiatan' => $this->namaKegiatan,
            'versi' => $this->versi,
            'status' => $this->status,
            'label_status' => $this->labelStatus,
        ];
    }
}
