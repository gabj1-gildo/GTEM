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
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (\Throwable $e, Request $request) {
            if ($request->header('X-Inertia')) {
                // Violação de Chave Única (duplicidade)
                if ($e instanceof \Illuminate\Database\UniqueConstraintViolationException) {
                    return back()->with('error', 'Atenção: Já existe um registro idêntico cadastrado com esses mesmos dados.');
                }

                // Violação de Integridade / Chave Estrangeira
                if ($e instanceof \Illuminate\Database\QueryException) {
                    $message = $e->getMessage();
                    if (str_contains($message, 'foreign key constraint') || str_contains($message, 'Integrity constraint violation')) {
                        return back()->with('error', 'Atenção: Esta operação não pode ser concluída porque existem outros registros vinculados.');
                    }
                    return back()->with('error', 'Erro no banco de dados ao processar esta operação. Verifique os dados informados.');
                }

                // Acesso Negado / Permissões
                if ($e instanceof \Illuminate\Auth\Access\AuthorizationException || ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpException && $e->getStatusCode() === 403)) {
                    return back()->with('error', $e->getMessage() ?: 'Acesso negado: Você não tem permissão para realizar esta operação.');
                }

                // Registro não encontrado
                if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException || ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpException && $e->getStatusCode() === 404)) {
                    return back()->with('error', 'O registro solicitado não foi localizado no sistema.');
                }

                // Erros 500 inesperados
                if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpException && $e->getStatusCode() >= 500) {
                    \Illuminate\Support\Facades\Log::error($e);
                    return back()->with('error', 'Ocorreu um erro no servidor ao processar sua solicitação: ' . $e->getMessage());
                }
            }

            return null;
        });
    })->create();
