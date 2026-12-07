<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

// KB-02: saluran privat notifikasi real-time (Reverb/Pusher dipasang pada Tahap 3).
Broadcast::channel('pengguna.{id}', fn (User $user, int $id): bool => $user->id_user === $id);

Broadcast::channel('utama', fn (User $user): bool => $user->isUtama());
