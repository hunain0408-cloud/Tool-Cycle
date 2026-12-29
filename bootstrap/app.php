<?php

use App\Security\EnsureAdmin;
use App\Security\EnsureCanList;
use App\Security\LogOutBlockedUser;
use App\Security\LowercaseEmail;
use App\Security\SecurityHeaders;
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
        $middleware->append(SecurityHeaders::class);
        $middleware->authenticateSessions(); // a changed password logs out every other device
        $middleware->web(append: [LowercaseEmail::class, LogOutBlockedUser::class]);
        $middleware->alias(['admin' => EnsureAdmin::class, 'can.list' => EnsureCanList::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
