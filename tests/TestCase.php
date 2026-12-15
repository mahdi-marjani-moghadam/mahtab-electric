<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function prepareUrlForRequest($uri)
    {
        if (is_string($uri)) {
            [$path, $query] = array_pad(explode('?', $uri, 2), 2, null);

            if ($path !== '/' && str_ends_with($path, '/')) {
                $absolute = str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
                    ? $path
                    : rtrim(url('/'), '/').'/'.ltrim($path, '/');

                return $absolute.($query !== null ? '?'.$query : '');
            }
        }

        return parent::prepareUrlForRequest($uri);
    }
}
