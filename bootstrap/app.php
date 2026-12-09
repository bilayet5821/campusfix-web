<?php

use App\Http\Middleware\EnsureAccountEligible;
use App\Http\Middleware\EnsureUserHasPermission;
use App\Http\Middleware\EnsureUserHasRole;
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
        $middleware->trustHosts(
            at: function (): array {
                $hosts = config('app.trusted_hosts');

                if ($hosts === []) {
                    $hosts = [parse_url((string) config('app.url'), PHP_URL_HOST)];
                }

                return array_map(
                    fn (string $host): string => '^'.preg_quote($host, '/').'$',
                    array_filter($hosts)
                );
            },
            subdomains: false
        );

        // alwaysdata terminates TLS at a trusted reverse proxy, removes any
        // client-supplied forwarding headers, and supplies these two headers.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO
        );

        $middleware->alias([
            'account.eligible' => EnsureAccountEligible::class,
            'role' => EnsureUserHasRole::class,
            'permission' => EnsureUserHasPermission::class,
        ]);

        $middleware->redirectGuestsTo(fn (Request $request): string => route('login'));
        $middleware->redirectUsersTo(fn (Request $request): string => route($request->user()?->authenticatedRouteName() ?? 'home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
