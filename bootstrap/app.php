<?php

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
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A broken ontology or rule file gets a readable page instead of a stack trace.
        $exceptions->render(function (App\Knowledge\KnowledgeException $e) {
            return response()->view('knowledge-error', ['message' => $e->getMessage()], 500);
        });
    })->create();
