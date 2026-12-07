<?php

namespace App\Console\Commands;

use App\Services\StatusKegiatanOtomatis;
use Illuminate\Console\Command;

class SelesaikanKegiatanOtomatis extends Command
{
    protected $signature = 'kegiatan:selesaikan';

    protected $description = 'Mengubah status kegiatan menjadi Selesai bila tanggal selesainya sudah lewat';

    public function handle(StatusKegiatanOtomatis $layanan): int
    {
        $jumlah = $layanan->jalankan();
        $this->info("{$jumlah} kegiatan diubah menjadi Selesai.");

        return self::SUCCESS;
    }
}
