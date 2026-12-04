<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'system.active' => \App\Http\Middleware\EnsureSystemIsActive::class,
            'module.permission' => \App\Http\Middleware\EnforceModulePermission::class,
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\LogUserActivity::class,
        ]);
        $middleware->redirectUsersTo('/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->wantsJson(),
        );

        $exceptions->render(function (\App\Exceptions\LockInPeriodException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message'          => $e->getMessage(),
                    'lock_in_period'   => true,
                    'lock_type'        => $e->lockType,
                    'lock_from_date'   => $e->lockFromDate,
                    'transaction_date' => $e->transactionDate,
                ], 423);
            }

            if ($request->headers->has('referer')) {
                return redirect()->back()->withInput()->with('error', $e->getMessage());
            }

            return redirect('/dashboard')->with('error', $e->getMessage());
        });
    })->create();
