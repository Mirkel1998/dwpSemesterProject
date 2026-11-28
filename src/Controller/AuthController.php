<?php

namespace App\Controller;

use App\Core\Auth;
use App\Core\Captcha;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Url;
use App\Service\AuthService;

// Login, registration, and logout.
final class AuthController
{
    public function __construct(
        private Request $request,
        private Response $response,
        private Csrf $csrf,
        private Captcha $captcha,
        private Auth $auth,
        private AuthService $authService
    ) {
    }

    public function login(): array
    {
        $this->redirectIfSignedIn();

        $errors = [];
        $username = '';
        if ($this->request->isPost()) {
            $this->csrf->check();
            $username = trim($this->request->post('username'));

            if (!$this->captcha->check($this->request->post('captcha'))) {
                $errors[] = 'Wrong captcha. Try the new image.';
            } elseif ($this->authService->login($username, $this->request->post('password'))) {
                $this->response->redirect(Url::page('index'));
            } else {
                $errors[] = 'Wrong username or password.';
            }
        }

        return ['pageTitle' => 'Login', 'errors' => $errors, 'username' => $username];
    }

    public function register(): array
    {
        $this->redirectIfSignedIn();

        $errors = [];
        $username = $email = '';
        if ($this->request->isPost()) {
            $this->csrf->check();
            $username = trim($this->request->post('username'));
            $email = trim($this->request->post('email'));

            if (!$this->captcha->check($this->request->post('captcha'))) {
                $errors[] = 'Wrong captcha. Try the new image.';
            } else {
                $errors = $this->authService->register($username, $email, $this->request->post('password'));
            }
            if (!$errors) {
                $this->response->redirect(Url::page('index'));
            }
        }

        return ['pageTitle' => 'Join', 'errors' => $errors, 'username' => $username, 'email' => $email];
    }

    // Log out only after a valid form token, clear the session, and return home.
    public function logout(): never
    {
        if ($this->request->isPost()) {
            $this->csrf->check();
            $this->auth->logout();
        }
        $this->response->redirect(Url::page('index'));
    }

    private function redirectIfSignedIn(): void
    {
        if ($this->auth->user()) {
            $this->response->redirect(Url::page('index'));
        }
    }
}
