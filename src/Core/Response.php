<?php

namespace App\Core;

// Ends the request with a redirect or an HTTP error.
final class Response
{
    public function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    public function notFound(string $message): never
    {
        $this->abort(404, $message);
    }

    public function forbidden(string $message): never
    {
        $this->abort(403, $message);
    }

    private function abort(int $status, string $message): never
    {
        http_response_code($status);
        exit($message);
    }
}
