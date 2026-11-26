<?php

namespace App\Core;

// Typed, read-only access to the incoming HTTP request.
final class Request
{
    public function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    // Query-string integer, or null when absent or not a valid integer.
    public function queryInt(string $key): ?int
    {
        return $this->toInt(filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT));
    }

    public function postInt(string $key): ?int
    {
        return $this->toInt(filter_input(INPUT_POST, $key, FILTER_VALIDATE_INT));
    }

    public function query(string $key, string $default = ''): string
    {
        $value = $_GET[$key] ?? $default;
        return is_string($value) ? $value : $default;
    }

    public function post(string $key, string $default = ''): string
    {
        $value = $_POST[$key] ?? $default;
        return is_string($value) ? $value : $default;
    }

    // Raw POST value (may be an array, e.g. checkbox lists).
    public function postRaw(string $key): mixed
    {
        return $_POST[$key] ?? null;
    }

    // Uploaded file entry from $_FILES, or null when the field is missing.
    public function file(string $key): ?array
    {
        $file = $_FILES[$key] ?? null;
        return is_array($file) && !is_array($file['error'] ?? null) ? $file : null;
    }

    private function toInt(int|false|null $value): ?int
    {
        return $value === false ? null : $value;
    }
}
