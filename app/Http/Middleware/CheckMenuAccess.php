<?php

namespace App\Http\Middleware;

use App\Support\RoleAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMenuAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $menuKey = RoleAccess::menuKeyFromRoute($request->route()?->getName());

        if ($menuKey !== null && ! RoleAccess::can($request->user(), $menuKey)) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka menu atau halaman ini.');
        }

        return $next($request);
    }
}
