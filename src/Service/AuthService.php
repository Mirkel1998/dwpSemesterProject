<?php

namespace App\Service;

use App\Core\Auth;
use App\Repository\UserRepository;
use PDOException;

// Sign-in and account-creation rules; reports problems as error messages.
final class AuthService
{
    public function __construct(
        private UserRepository $users,
        private Auth $auth,
        private Gamification $gamification
    ) {
    }

    // Verify the credentials, then start the session and apply daily-login rewards.
    public function login(string $username, string $password): bool
    {
        $row = $this->users->findCredentials($username);
        if (!$row || !password_verify($password, $row['password_hash'])) {
            return false;
        }

        $this->auth->login((int) $row['userID']);
        $this->gamification->onLogin((int) $row['userID']);
        return true;
    }

    // Validate and create the account, sign the new user in, and apply first-login
    // rewards. Returns error messages; an empty list means the user is registered.
    public function register(string $username, string $email, string $password): array
    {
        $errors = [];
        if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $username)) {
            $errors[] = 'Username: 3-20 letters, numbers or underscores.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            $errors[] = 'Enter a valid email.';
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            $errors[] = 'Password must be between 8 and 72 characters.';
        } elseif (strcasecmp($password, $username) === 0) {
            $errors[] = 'Password must not be the same as your username.';
        }
        if ($errors) {
            return $errors;
        }

        try {
            // Store only a one-way password hash; never write the raw password.
            $userId = $this->users->create($username, $email, password_hash($password, PASSWORD_DEFAULT));
            $this->auth->login($userId);
            $this->gamification->onRegister($userId);
            return [];
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                return ['Username or email already taken.'];
            }
            error_log($ex->getMessage());
            return ['Could not create account.'];
        }
    }
}
