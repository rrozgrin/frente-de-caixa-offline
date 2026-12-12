<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictLocalAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $remoteAddress = $request->server('REMOTE_ADDR');
        $host = $request->server('HTTP_HOST');

        if ($remoteAddress !== '127.0.0.1' || ! is_string($host) || ! preg_match('/\A127\.0\.0\.1(?::[0-9]{1,5})?\z/', $host)) {
            return response('Acesso permitido apenas pelo endereço local 127.0.0.1.', 403);
        }

        return $next($request);
    }
}
