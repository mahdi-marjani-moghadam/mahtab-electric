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

        $uri = $request->getRequestUri();
        [$rawPath, $query] = array_pad(explode('?', $uri, 2), 2, null);

        if ($rawPath === '/index.php' || str_starts_with($rawPath, '/index.php/')) {
            $target = substr($rawPath, strlen('/index.php')) ?: '/';

            return redirect()->away($this->encodePath($target).($query !== null ? '?'.$query : ''), 301);
        }

        $path = '/'.ltrim(rawurldecode($request->path()), '/');
        $normalized = rtrim($path, '/') ?: '/';

        if ($request->query('add-to-cart') !== null) {
            return redirect()->away($this->encodePath($normalized), 301);
        }

        if ($normalized === '/') {
            return $next($request);
        }

        $legacyPaths = [
            '/جبه-تقسیم-ip-دار' => '/جعبه-تقسیم-ip-دار',
            '/لوله-خرطومی-شیلدددار' => '/لوله-خرطومی-شیلددار',
            '/cart' => '/محصولات',
            '/p-c/محصولات/لوله-فلکسیبل/لوله-فلکسیبل-گالوانیزه' => '/لوله-فلکسیبل-گالوانیزه',
            '/p-c/لوله-خرطومی/لوله-پلی-آمید/لوله-پلی-آمید-برق' => '/لوله-پلی-آمید-برق',
        ];

        if (isset($legacyPaths[$normalized])) {
            return redirect()->away($this->encodePath($legacyPaths[$normalized]), 301);
        }

        if ($normalized === '/shop' || preg_match('#^/shop/page/\d+$#', $normalized)) {
            return redirect('/', 301);
        }

        if ($normalized === '/feed') {
            return redirect('/', 301);
        }

        if (str_ends_with($normalized, '/feed')) {
            return redirect()->away($this->encodePath(substr($normalized, 0, -5)), 301);
        }

        if (preg_match('#^/\d{4}(/\d{2})?(/\d{2})?$#', $normalized)) {
            return redirect()->away($this->encodePath('/وبلاگ'), 301);
        }

        if (preg_match('#^/author/[^/]+$#', $normalized)) {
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
