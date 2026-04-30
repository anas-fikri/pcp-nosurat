<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin.only' => \App\Http\Middleware\AdminOnly::class,
            'super.admin.only' => \App\Http\Middleware\SuperAdminOnly::class,
            'organization.scope' => \App\Http\Middleware\OrganizationScope::class,
            'department.scope' => \App\Http\Middleware\DepartmentScope::class,
            'json.cleanup' => \App\Http\Middleware\JsonResponseCleanup::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Handle 419 CSRF token expired - redirect back with friendly message
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Sesi Anda telah berakhir. Silakan refresh halaman dan coba lagi.'], 419);
            }

            return redirect()->back()
                ->withInput($request->except(['_token', 'password', 'password_confirmation']))
                ->with('error', 'Sesi Anda telah berakhir. Data Anda telah disimpan sementara, silakan submit ulang.');
        });
    })->create();

