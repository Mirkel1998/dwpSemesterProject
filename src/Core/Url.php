<?php

namespace App\Core;

// Single place that turns a page name into a URL, so changing the URL style
// later (e.g. clean URLs) only touches this class.
final class Url
{
    public static function page(string $page, array $query = []): string
    {
        $url = $page . '.php';
        return $query ? $url . '?' . http_build_query($query) : $url;
    }
}
