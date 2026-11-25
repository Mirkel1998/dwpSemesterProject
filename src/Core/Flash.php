<?php

namespace App\Core;

// One-time messages queued by one request and shown by the next page header.
final class Flash
{
    private const KEY = 'flash';

    public function __construct(private Session $session)
    {
    }

    public function add(string $type, string $message): void
    {
        $messages = $this->session->get(self::KEY, []);
        $messages[] = ['type' => $type, 'message' => $message];
        $this->session->set(self::KEY, $messages);
    }

    public function pull(): array
    {
        return $this->session->pull(self::KEY, []);
    }
}
