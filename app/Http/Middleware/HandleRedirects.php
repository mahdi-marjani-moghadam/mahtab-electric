<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use App\Support\ContentCache;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandleRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = '/'.ltrim(rawurldecode($request->path()), '/');
        $normalized = rtrim($path, '/') ?: '/';

        if ($normalized === '/') {
            return $next($request);
        }

        if ($normalized === '/shop' || preg_match('#^/shop/page/\d+$#', $normalized)) {
            return redirect('/', 301);
        }

        $redirects = ContentCache::remember('redirects:map', fn () => Redirect::query()->get()->keyBy('from_path'));

        $redirect = $redirects->get($path);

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

        return redirect()->away($to, $redirect->status_code ?: 301);
    }

    private function encodePath(string $path): string
    {
        $path = rawurldecode('/'.ltrim($path, '/'));

        $encoded = implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));
        $encoded = trim($encoded, '/');

        return $encoded === '' ? '/' : '/'.$encoded.'/';
    }
}
