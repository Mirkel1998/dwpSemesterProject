<?php

namespace App\Repository;

use PDO;
use PDOException;

// Read and update access to the company presentation, and the theaters it lists.
final class CompanyRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    // The presentation row, or null when it is missing or the migration has not been run.
    public function info(): ?array
    {
        try {
            $row = $this->pdo->query(
                'SELECT name, tagline, about, email, phone, address, opening_hours FROM company_info WHERE companyID = 1'
            )->fetch();
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return null;
        }
        return $row ?: null;
    }

    public function update(array $info): void
    {
        $this->pdo->prepare(
            'UPDATE company_info
             SET name = ?, tagline = ?, about = ?, email = ?, phone = ?, address = ?, opening_hours = ?
             WHERE companyID = 1'
        )->execute([
            $info['name'], $info['tagline'], $info['about'], $info['email'],
            $info['phone'], $info['address'], $info['opening_hours'],
        ]);
    }

    public function theaters(): array
    {
        return $this->pdo->query(
            'SELECT name, city, seat_rows * seats_per_row AS seats FROM theaters ORDER BY city, name'
        )->fetchAll();
    }
}
