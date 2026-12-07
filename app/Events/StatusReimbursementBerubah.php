<?php

namespace App\Events;

use App\Models\Reimbursement;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** KB-02 untuk reimbursement (KF-031). Dikirim setelah transaksi commit. */
class StatusReimbursementBerubah implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public int $idReimbursement,
        public int $idKegiatan,
        public int $idPengaju,
        public string $namaKegiatan,
        public string $status,
        public string $labelStatus,
    ) {
    }

    public static function dari(Reimbursement $reimbursement): self
    {
        $reimbursement->loadMissing('kegiatan');

        return new self(
            $reimbursement->id_reimbursement,
            $reimbursement->id_kegiatan,
            $reimbursement->id_user,
            $reimbursement->kegiatan->nama_kegiatan,
            $reimbursement->status->value,
            $reimbursement->status->label(),
        );
    }

    /** @return array<int, Channel> */
    public function broadcastOn(): array
    {
        $saluran = [new PrivateChannel('pengguna.'.$this->idPengaju)];

        if ($this->status === 'diajukan' || $this->status === 'disetujui') {
            $saluran[] = new PrivateChannel('utama');
        }

        return $saluran;
    }

    public function broadcastAs(): string
    {
        return 'reimbursement.status-berubah';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'id_reimbursement' => $this->idReimbursement,
            'id_kegiatan' => $this->idKegiatan,
            'kegiatan' => $this->namaKegiatan,
            'status' => $this->status,
            'label_status' => $this->labelStatus,
        ];
    }
}
