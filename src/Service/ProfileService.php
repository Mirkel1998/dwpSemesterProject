<?php

namespace App\Service;

use App\Repository\UserRepository;
use PDOException;

// Account-settings rules for a signed-in member.
final class ProfileService
{
    public function __construct(private UserRepository $users)
    {
    }

    // Change email and optionally password; the current password is always required.
    // Returns error messages; an empty list means the account was updated.
    public function updateSettings(int $userId, string $email, string $newPassword, string $currentPassword): array
    {
        $errors = [];
        if (!password_verify($currentPassword, $this->users->passwordHashOf($userId))) {
            $errors[] = 'Current password is wrong.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            $errors[] = 'Enter a valid email.';
        }
        if ($newPassword !== '' && strlen($newPassword) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        }
        if ($errors) {
            return $errors;
        }

        try {
            $this->users->updateEmail($userId, $email);
            // Change the password only when a new one was supplied.
            if ($newPassword !== '') {
                $this->users->updatePasswordHash($userId, password_hash($newPassword, PASSWORD_DEFAULT));
            }
            return [];
        } catch (PDOException $ex) {
            return [$ex->getCode() === '23000' ? 'Email already in use.' : 'Could not update account.'];
        }
    }
}
