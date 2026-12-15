<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandleRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET')) {
            return $next($request);
        }

        $path = '/'.ltrim(rawurldecode($request->path()), '/');

        if ($path === '/') {
            return $next($request);
        }

        $redirect = Redirect::query()->where('from_path', $path)->first();

        if (! $redirect) {
            return $next($request);
        }

        if (rtrim($redirect->from_path, '/') === rtrim($redirect->to_path, '/')) {
            return $next($request);
        }

        $redirect->increment('hits');

        $to = $redirect->to_path;

        if (! str_starts_with($to, 'http://') && ! str_starts_with($to, 'https://')) {
            $to = $this->encodePath($to);
        }

        return redirect()->to($to, $redirect->status_code ?: 301);
    }

    private function encodePath(string $path): string
    {
        $path = rawurldecode('/'.ltrim($path, '/'));
        $trailingSlash = str_ends_with($path, '/') && $path !== '/';

        $encoded = implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));
        $encoded = '/'.$encoded;

        if ($trailingSlash) {
            $encoded .= '/';
        }

        return $encoded;
    }
}
