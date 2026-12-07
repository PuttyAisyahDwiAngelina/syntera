<?php

use App\Exceptions\AturanBisnisException;
use App\Http\Middleware\PastikanPenggunaAktif;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(__DIR__.'/../routes/channels.php', ['middleware' => ['web', 'auth']])
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [\App\Http\Middleware\SinkronStatusKegiatan::class]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'aktif' => PastikanPenggunaAktif::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Pelanggaran aturan bisnis (AturanBisnisException maupun DomainException dari guard model) -> 422.
        $exceptions->render(function (DomainException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'pesan' => $e->getMessage(),
                    'kode' => $e instanceof AturanBisnisException ? $e->kode : null,
                ], 422);
            }

            return back()->withInput()->withErrors(['aturan' => $e->getMessage()]);
        });

        // Penolakan Policy/Gate (mis. pemisahan tugas AB-03). Laravel mengubah AuthorizationException
        // menjadi AccessDeniedHttpException sebelum callback render dipanggil.
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            $pesan = $e->getMessage() !== '' ? $e->getMessage() : 'Anda tidak berwenang melakukan tindakan ini.';

            if ($request->expectsJson()) {
                return response()->json(['pesan' => $pesan], 403);
            }

            return back()->withErrors(['aturan' => $pesan]);
        });
    })->create();
