<?php

namespace App\Service;

use App\Repository\CompanyRepository;
use PDOException;

// Validation and storage rules for the company presentation shown on the home page.
final class CompanyService
{
    public const FIELDS = ['name', 'tagline', 'about', 'email', 'phone', 'address', 'opening_hours'];

    public function __construct(private CompanyRepository $company)
    {
    }

    public function info(): ?array
    {
        return $this->company->info();
    }

    // Validate and save. Returns error messages; an empty list means the information was saved.
    public function save(array $form): array
    {
        $errors = [];
        if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 100) {
            $errors[] = 'Enter a company name between 2 and 100 characters.';
        }
        if (mb_strlen($form['tagline']) < 3 || mb_strlen($form['tagline']) > 150) {
            $errors[] = 'Enter a tagline between 3 and 150 characters.';
        }
        if (mb_strlen($form['about']) < 20 || mb_strlen($form['about']) > 3000) {
            $errors[] = 'The description must be between 20 and 3000 characters.';
        }
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($form['email']) > 255) {
            $errors[] = 'Enter a valid contact email address.';
        }
        if ($form['phone'] !== '' && !preg_match('/^[0-9+() \-]{5,30}$/', $form['phone'])) {
            $errors[] = 'Enter a phone number with 5-30 digits, spaces, +, - or parentheses.';
        }
        if (mb_strlen($form['address']) > 200) {
            $errors[] = 'The address can be at most 200 characters.';
        }
        if (mb_strlen($form['opening_hours']) < 3 || mb_strlen($form['opening_hours']) > 150) {
            $errors[] = 'Enter opening hours between 3 and 150 characters.';
        }
        if ($errors) {
            return $errors;
        }

        try {
            $this->company->update($form);
            return [];
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return ['The company information could not be saved right now.'];
        }
    }
}
