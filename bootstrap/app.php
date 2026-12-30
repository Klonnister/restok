<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\CompanyMeta;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->redirectGuestsTo(fn () => route('admin'));
        $middleware->redirectUsersTo(fn () => route('products.index'));

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (NotFoundHttpException $_e, Request $request) {
            return Inertia::render('errors/404', [
                'logoUrl' => CompanyMeta::getValue('logo') ?: url('/images/logos/logo-color.png'),
                'companyName' => CompanyMeta::getValue('name', config('app.name')),
            ])->toResponse($request)->setStatusCode(404);
        });

        $exceptions->render(function (MethodNotAllowedHttpException $_e, Request $request) {
            return Inertia::render('errors/404', [
                'logoUrl' => CompanyMeta::getValue('logo') ?: url('/images/logos/logo-color.png'),
                'companyName' => CompanyMeta::getValue('name', config('app.name')),
            ])->toResponse($request)->setStatusCode(404);
        });

        $exceptions->render(function (HttpException $e, Request $request) {
            return match ($e->getStatusCode()) {
                403 => Inertia::render('errors/403')
                    ->toResponse($request)
                    ->setStatusCode(403),
                419 => redirect()->route('admin')
                    ->withErrors(['session' => 'Tu sesión expiró. Inicia sesión de nuevo.']),
                default => null,
            };
        });

        $exceptions->render(function (Throwable $_e, Request $request) {
            if (config('app.debug')) {
                return;
            }

            try {
                $logoUrl = CompanyMeta::getValue('logo') ?: url('/images/logos/logo-color.png');
                $companyName = CompanyMeta::getValue('name', config('app.name'));
            } catch (Throwable) {
                $logoUrl = url('/images/logos/logo-color.png');
                $companyName = config('app.name');
            }

            return Inertia::render('errors/500', [
                'logoUrl' => $logoUrl,
                'companyName' => $companyName,
            ])->toResponse($request)->setStatusCode(500);
        });
    })->create();
