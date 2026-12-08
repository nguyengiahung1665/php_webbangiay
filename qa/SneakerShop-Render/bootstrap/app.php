<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    // [SOCKET] Bật broadcasting + đăng ký routes/channels.php.
    // Route "broadcasting/auth" tự được tạo để Laravel Echo xác thực
    // quyền nghe private channel (yêu cầu user đã đăng nhập).
    ->withBroadcasting(
        __DIR__ . '/../routes/channels.php',
        ['middleware' => ['web', 'auth']],
    )
    ->withMiddleware(function (Middleware $middleware): void {
        if (getenv('RENDER') === 'true') {
            $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_PROTO);
        }
        $middleware->appendToGroup('web', [\App\Http\Middleware\EnsureAccountActive::class, \App\Http\Middleware\TrackStoreVisit::class]);
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'account.active' => \App\Http\Middleware\EnsureAccountActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['account_name', 'account_number', 'transaction']);
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
