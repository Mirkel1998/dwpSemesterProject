<?php

namespace App\Controller;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Url;
use App\Repository\ContactMessageRepository;
use App\Repository\UserRepository;
use App\Service\ContactService;

// Public contact form and the admin-only inbox for its messages.
final class ContactController
{
    public function __construct(
        private Request $request,
        private Response $response,
        private Csrf $csrf,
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

            $errors = $this->contact->submit($user ? (int) $user['userID'] : null, $form);
            if (!$errors) {
                $this->flash->add('success', 'Thanks for reaching out. Your message has been sent to the cinema team.');
                $this->response->redirect(Url::page('contact'));
            }
        }

        return ['pageTitle' => 'Contact', 'form' => $form, 'errors' => $errors];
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
