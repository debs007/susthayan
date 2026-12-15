<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Super franchises have every catalogue product permanently in stock, so
 * purchase orders don't exist for them - the menu hides them, and this
 * stops the pages being reached directly.
 */
class EnsureRaisesPurchaseOrders
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user()?->franchise?->isSuper(), 404, 'Super franchises are always fully stocked and don\'t raise purchase orders.');

        return $next($request);
    }
}
