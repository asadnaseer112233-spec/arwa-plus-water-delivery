<?php

namespace App\Http\Middleware;

use App\Services\AdminAudit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogAdminActions
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            $route = $request->route();

            AdminAudit::log('action', [
                'action' => $route?->getName() ?: $request->path(),
                'details' => AdminAudit::requestDetails($request),
            ], $request);
        }

        return $response;
    }
}
