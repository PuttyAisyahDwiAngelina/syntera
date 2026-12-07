<?php

namespace App\Http\Middleware;

use App\Services\StatusKegiatanOtomatis;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cadangan bagi penjadwal: bila `schedule:run` tidak aktif, status kegiatan tetap diperbarui otomatis saat aplikasi dipakai
 * (paling sering sekali tiap 10 menit, hanya untuk pengguna yang sudah masuk).
 */
class SinkronStatusKegiatan
{
    public function __construct(private readonly StatusKegiatanOtomatis $layanan)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() !== null && Cache::add('sinkron_status_kegiatan', true, now()->addMinutes(10))) {
            $this->layanan->jalankan();
        }

        return $next($request);
    }
}
