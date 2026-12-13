<?php

namespace App\Http\Middleware;

use App\Services\ReceivableService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class SettleDueReceivables
{
    public function __construct(private ReceivableService $receivables) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (Schema::hasTable('receivables')) {
            $this->receivables->settleDue();
        }

        return $next($request);
    }
}
