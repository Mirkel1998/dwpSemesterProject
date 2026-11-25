<?php

namespace App\Core;

use App\Repository\UserRepository;

// Who is signed in, and the guards that protect member-only and admin pages.
final class Auth
{
    private const KEY = 'userID';

    private ?array $user = null;
    private bool $loaded = false;

    public function __construct(
        private Session $session,
        private UserRepository $users,
        private Flash $flash,
        private Response $response
    ) {
    }

    // Look the signed-in user up once per request.
    public function user(): ?array
    {
        if (!$this->loaded) {
            $id = $this->session->get(self::KEY);
            $this->user = $id !== null ? $this->users->findProfile((int) $id) : null;
            $this->loaded = true;
        }
        return $this->user;
    }

    // Redirect guests to login; return the signed-in user's account data.
    public function requireLogin(): array
    {
        $user = $this->user();
        if (!$user) {
            $this->flash->add('error', 'Insert coin: please log in first.');
            $this->response->redirect(Url::page('login'));
        }
        return $user;
    }

    public function requireAdmin(): array
    {
        $user = $this->requireLogin();
        if ($user['role'] !== 'admin') {
            $this->response->forbidden('Admins only.');
        }
        return $user;
    }

    public function login(int $userId): void
    {
        $this->session->regenerate();
        $this->session->set(self::KEY, $userId);
        $this->loaded = false;
    }

    public function logout(): void
    {
        $this->session->destroy();
        $this->user = null;
        $this->loaded = true;
    }
}
