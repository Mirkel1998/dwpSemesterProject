<?php

namespace App\Controller;

use App\Core\Auth;
use App\Core\Captcha;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Url;
use App\Repository\ContactMessageRepository;
use App\Repository\UserRepository;
use App\Service\ContactService;

// Public contact form and the admin-only inbox for its messages.
final class ContactController
{
    private const RATE_LIMIT_KEY = 'contact_submission_timestamps';
    private const RATE_LIMIT_MAX = 3;
    private const RATE_LIMIT_WINDOW_SECONDS = 600;

    public function __construct(
        private Request $request,
        private Response $response,
        private Session $session,
        private Csrf $csrf,
        private Captcha $captcha,
        private Flash $flash,
        private Auth $auth,
        private ContactService $contact,
        private ContactMessageRepository $messages,
        private UserRepository $users
    ) {
    }

    public function contact(): array
    {
        $user = $this->auth->user();
        $needsCaptcha = !$user;
        $form = [
            'name' => $user['username'] ?? '',
            'email' => $user ? $this->users->emailOf((int) $user['userID']) : '',
            'subject' => '',
            'message' => '',
        ];
        $errors = [];

        if ($this->request->isPost()) {
            $this->csrf->check();
            foreach ($form as $field => $_) {
                $form[$field] = trim($this->request->post($field));
            }

            $now = time();
            $timestamps = $this->session->get(self::RATE_LIMIT_KEY, []);
            $timestamps = is_array($timestamps) ? $timestamps : [];
            $timestamps = array_values(array_filter(
                $timestamps,
                static fn ($timestamp): bool =>
                    is_int($timestamp) && $timestamp > $now - self::RATE_LIMIT_WINDOW_SECONDS
            ));
            sort($timestamps, SORT_NUMERIC);

            if ($needsCaptcha && !$this->captcha->check($this->request->post('captcha'))) {
                $errors[] = 'Wrong captcha. Try the new image.';
            } elseif (count($timestamps) >= self::RATE_LIMIT_MAX) {
                $minutes = max(1, (int) ceil(
                    ($timestamps[0] + self::RATE_LIMIT_WINDOW_SECONDS - $now) / 60
                ));
                $errors[] = 'You have sent 3 messages recently. Please try again in about '
                    . $minutes . ' minute' . ($minutes === 1 ? '' : 's') . '.';
            } else {
                $errors = $this->contact->submit($user ? (int) $user['userID'] : null, $form);
                if (!$errors) {
                    $timestamps[] = $now;
                    $this->session->set(self::RATE_LIMIT_KEY, $timestamps);
                }
            }

            if (!$errors) {
                $this->flash->add('success', 'Thanks for reaching out. Your message has been sent to the cinema team.');
                $this->response->redirect(Url::page('contact'));
            }
        }

        return ['pageTitle' => 'Contact', 'form' => $form, 'errors' => $errors, 'needsCaptcha' => !$user];
    }

    // Admin-only inbox; POST marks a message as read or new.
    public function inbox(): array
    {
        $this->auth->requireAdmin();

        if ($this->request->isPost()) {
            $this->csrf->check();
            $error = $this->contact->setStatus($this->request->postInt('messageID'), $this->request->post('status'));
            if ($error) {
                $this->flash->add('error', $error);
            } else {
                $this->flash->add('success', 'Contact message updated.');
            }
            $this->response->redirect(Url::page('contact_messages'));
        }

        return ['pageTitle' => 'Contact messages', 'messages' => $this->messages->listInbox()];
    }
}
