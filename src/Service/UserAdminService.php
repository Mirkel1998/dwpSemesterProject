<?php

namespace App\Service;

use App\Repository\UserRepository;
use PDOException;

// Admin rules for creating, editing, and deleting user accounts.
final class UserAdminService
{
    public function __construct(private UserRepository $users)
    {
    }

    // Returns an error message, or null when the user was deleted.
    public function delete(?int $targetId, int $adminId): ?string
    {
        if (!$targetId) {
            return 'Invalid user.';
        }
        if ($targetId === $adminId) {
            return 'You cannot delete your own account here.';
        }

        try {
            $this->users->deleteWithDependents($targetId);
            return null;
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return 'Could not delete user.';
        }
    }

    // Validate and save a user: update when $id is given, otherwise create.
    // $form holds username, email, role and xp (xp is false when invalid).
    // Returns error messages; an empty list means the user was saved.
    public function save(?int $id, array $form, string $password): array
    {
        $errors = [];
        if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $form['username'])) {
            $errors[] = 'Username: 3-20 letters, numbers or underscores.';
        }
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || strlen($form['email']) > 255) {
            $errors[] = 'Enter a valid email.';
        }
        if ($form['xp'] === false) {
            $errors[] = 'XP must be a non-negative number.';
        }
        if (($password !== '' || !$id) && strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters' . ($id ? ' (leave blank to keep).' : '.');
        }
        if ($errors) {
            return $errors;
        }

        try {
            // Keep level in sync with the submitted XP and only replace an
            // existing password when the admin entered a non-empty new one.
            $level = LevelRules::levelForXp((int) $form['xp']);
            if ($id) {
                $this->users->update($id, $form['username'], $form['email'], $form['role'], (int) $form['xp'], $level);
                if ($password !== '') {
                    $this->users->updatePasswordHash($id, password_hash($password, PASSWORD_DEFAULT));
                }
            } else {
                $this->users->create(
                    $form['username'],
                    $form['email'],
                    password_hash($password, PASSWORD_DEFAULT),
                    $form['role'],
                    (int) $form['xp'],
                    $level
                );
            }
            return [];
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                return ['Username or email already taken.'];
            }
            error_log($ex->getMessage());
            return ['Could not save user.'];
        }
    }
}
