<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequireAdmin;
use App\Http\Middleware\RequireClient;
use App\Http\Middleware\RequireGuideEditor;
use App\Http\Middleware\RequireOrdersModule;
use App\Http\Middleware\RequireProvider;
use App\Http\Middleware\RequireSessionUser;
use App\Http\Middleware\ResolveBroadcastAuthUser;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        ['middleware' => ['web', ResolveBroadcastAuthUser::class]],
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
        $middleware->alias([
            'session.auth' => RequireSessionUser::class,
            'provider.auth' => RequireProvider::class,
            'client.auth' => RequireClient::class,
            'admin.auth' => RequireAdmin::class,
            'guide.editor' => RequireGuideEditor::class,
            'module.pedidos' => RequireOrdersModule::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Un trigger de Postgres (RAISE EXCEPTION sin SQLSTATE explícito) llega
        // como QueryException con código 'P0001'. Se distingue de otros errores
        // de base de datos (violación de unicidad, FK, etc.) para mostrar el
        // mensaje de la regla de negocio en vez de un error 500 genérico.
        $exceptions->render(function (QueryException $e, Request $request) {
            if ($e->getCode() !== 'P0001') {
                return null;
            }

            $message = 'No se pudo completar la operación por una regla del negocio.';

            if (preg_match('/ERROR:\s*(.+?)(?:\s*CONTEXT:|$)/s', $e->getMessage(), $matches)) {
                $message = trim($matches[1]);
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => $message], 422);
            }

            return back()->with('error', $message)->withInput();
        });
    })->create();
