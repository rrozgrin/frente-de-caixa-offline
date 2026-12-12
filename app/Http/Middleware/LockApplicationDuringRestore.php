<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LockApplicationDuringRestore
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $directory = storage_path('framework');
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            abort(503, 'Não foi possível acessar o bloqueio da aplicação.');
        }
        $handle = fopen($directory.DIRECTORY_SEPARATOR.'database-access.lock', 'c');
        if ($handle === false) {
            abort(503, 'Não foi possível acessar o bloqueio da aplicação.');
        }
        $mode = $request->isMethod('POST') && $request->is('backups/restore') ? LOCK_EX : LOCK_SH | LOCK_NB;
        try {
            if (! flock($handle, $mode)) {
                abort(503, 'Não foi possível acessar o bloqueio da aplicação.');
            }

            return $next($request);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
