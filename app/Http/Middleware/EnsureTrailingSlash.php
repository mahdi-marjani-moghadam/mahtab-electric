<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTrailingSlash
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $uri = $request->getRequestUri();
        [$path, $query] = array_pad(explode('?', $uri, 2), 2, null);

        if ($path === '/' || str_ends_with($path, '/')) {
            return $next($request);
        }

        if (preg_match('/\.[a-z0-9]+$/i', $path) || preg_match('#^/(admin|livewire|api|storage|build|up)(/|$)#', $path)) {
            return $next($request);
        }

        $target = $path.'/'.($query !== null ? '?'.$query : '');

        return redirect()->away($target, 301);
    }
}
