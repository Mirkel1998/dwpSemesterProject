<?php

namespace App\Core;

// Per-session form token protecting state-changing POST requests.
final class Csrf
{
    private const KEY = 'csrf';

    public function __construct(private Session $session, private Response $response)
    {
    }

    public function token(): string
    {
        // Reuse one unpredictable token for every form in this session.
        $token = $this->session->get(self::KEY);
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::KEY, $token);
        }
        return $token;
    }

    public function field(): string
    {
        return '<input type="hidden" name="csrf" value="' . $this->token() . '">';
    }

    // Reject submissions with a missing or incorrect token.
    public function check(): void
    {
        $sent = $_POST['csrf'] ?? '';
        if (!is_string($sent) || !hash_equals($this->token(), $sent)) {
            $this->response->forbidden('Invalid form token. Go back and try again.');
        }
    }
}
