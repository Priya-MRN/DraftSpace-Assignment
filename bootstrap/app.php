<?php

use App\Http\Middleware\HandleInertiaRequests;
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
    ->withMiddleware(function (Middleware $middleware) {
        // Editor text must be stored exactly as typed. The global "trim" and
        // "empty string to null" middleware would strip the spaces at the edge
        // of formatted runs ("bold " + "next"), gluing words together on reload.
        $isDocumentSave = fn (Request $request) => $request->is('documents/*') && $request->isMethod('PATCH');
        $middleware->trimStrings(except: [$isDocumentSave]);
        $middleware->convertEmptyStringsToNull(except: [$isDocumentSave]);

        // Behind the hosting platform's proxy: trust its forwarded headers.
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
