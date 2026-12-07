<?php

namespace App\Service;

use App\Core\ScheduledTask;
use App\Repository\ContactMessageRepository;
use PDOException;

// Validation and storage rules for contact-form messages and the admin inbox.
final class ContactService
{
    public const STATUSES = ['new', 'read'];
    private const PURGE_AFTER_DAYS = 7;

    public function __construct(private ContactMessageRepository $messages, private ScheduledTask $tasks)
    {
    }

    // Automatic housekeeping: once a day, deletes messages an admin has read that are over a week old.
    public function purgeReadMessages(): void
    {
        $this->tasks->runDaily(
            'contact_purge',
            fn () => $this->messages->deleteReadOlderThan(self::PURGE_AFTER_DAYS)
        );
    }

    // Validate and store a message. Returns error messages; empty means sent.
    public function submit(?int $userId, array $form): array
    {
        $errors = [];
        if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 100) {
            $errors[] = 'Enter a name between 2 and 100 characters.';
        }
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($form['email']) > 255) {
            $errors[] = 'Enter a valid email address.';
        }
        if (mb_strlen($form['subject']) < 3 || mb_strlen($form['subject']) > 150) {
            $errors[] = 'Enter a subject between 3 and 150 characters.';
        }
        if (mb_strlen($form['message']) < 10 || mb_strlen($form['message']) > 5000) {
            $errors[] = 'Your message must be between 10 and 5000 characters.';
        }
        if ($errors) {
            return $errors;
        }

        try {
            $this->messages->create($userId, $form['name'], $form['email'], $form['subject'], $form['message']);
            return [];
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return ['Your message could not be sent right now. Please try again later.'];
        }
    }

    // Returns an error message, or null when the status was updated.
    public function setStatus(?int $messageId, string $status): ?string
    {
        if (!$messageId || !in_array($status, self::STATUSES, true)) {
            return 'Invalid contact message update.';
        }

        try {
            $this->messages->setStatus($messageId, $status);
            return null;
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return 'Could not update the contact message.';
        }
    }
}
