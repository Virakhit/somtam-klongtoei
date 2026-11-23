<?php

use App\Http\Middleware\RejectSuspendedBackOfficeSession;
use App\Http\Middleware\RequireBackOfficePasswordChange;
use Illuminate\Contracts\Session\Middleware\AuthenticatesSessions;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: RejectSuspendedBackOfficeSession::class);
        $middleware->appendToPriorityList(StartSession::class, RejectSuspendedBackOfficeSession::class);
        $middleware->appendToPriorityList(AuthenticatesSessions::class, RequireBackOfficePasswordChange::class);

        $middleware->redirectGuestsTo(fn (Request $request) => route(
            $request->routeIs('back-office.employee') ? 'employee.login' : 'login'
        ));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
