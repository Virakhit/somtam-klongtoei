<?php

use App\Http\Middleware\ConfigureQuickTunnel;
use App\Http\Middleware\QrOrderHeaders;
use App\Http\Middleware\RejectSuspendedBackOfficeSession;
use App\Http\Middleware\RequireBackOfficePasswordChange;
use Illuminate\Contracts\Session\Middleware\AuthenticatesSessions;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: ['127.0.0.1'], headers: Request::HEADER_X_FORWARDED_PROTO);
        $middleware->append(ConfigureQuickTunnel::class);
        $middleware->web(append: RejectSuspendedBackOfficeSession::class);
        $middleware->appendToPriorityList(StartSession::class, RejectSuspendedBackOfficeSession::class);
        $middleware->appendToPriorityList(AuthenticatesSessions::class, RequireBackOfficePasswordChange::class);

        $middleware->redirectGuestsTo(fn (Request $request) => route(
            match (true) {
                $request->routeIs('customer.*') => 'customer.login',
                $request->routeIs('back-office.employee') => 'employee.login',
                default => 'login',
            }
        ));
        $middleware->redirectUsersTo(fn (Request $request) => route(
            $request->user()->back_office_role === null ? 'customer.profile' : 'dashboard'
        ));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if ($request->routeIs('ordering.service-calls.*')) {
                return QrOrderHeaders::apply($response);
            }

            if ($request->routeIs('back-office.front-alerts.*')) {
                $response->headers->set('Cache-Control', 'no-store, private');
            }

            return $response;
        });
    })->create();
