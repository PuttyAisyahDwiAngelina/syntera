<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Setiap pergantian hari (setelah 23.59), kegiatan yang tanggal selesainya sudah lewat otomatis menjadi Selesai.
Schedule::command('kegiatan:selesaikan')->dailyAt('00:01');
