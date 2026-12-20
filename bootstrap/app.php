<?php

use App\Http\Middleware\Akses;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['akses' => Akses::class]);
        // Tamu yang membuka halaman /mitra diarahkan ke login Portal Mitra, selain itu ke login pegawai
        $middleware->redirectGuestsTo(fn ($request) => $request->is('mitra', 'mitra/*') ? route('portal.login') : route('login'));
        $middleware->redirectUsersTo(fn () => route('beranda'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
