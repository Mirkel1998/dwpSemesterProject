<?php

namespace App\Repository;

use PDO;

// Persistence for contact-form messages.
final class ContactMessageRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function create(?int $userId, string $name, string $email, string $subject, string $message): void
    {
        $this->pdo->prepare(
            'INSERT INTO contact_messages (userID, name, email, subject, message) VALUES (?, ?, ?, ?, ?)'
        )->execute([$userId, $name, $email, $subject, $message]);
    }

    public function setStatus(int $id, string $status): void
    {
        $this->pdo->prepare('UPDATE contact_messages SET status = ? WHERE contactID = ?')->execute([$status, $id]);
    }

    public function listInbox(): array
    {
        return $this->pdo->query(
            "SELECT contactID, name, email, subject, message, status, created_at
             FROM contact_messages
             ORDER BY status = 'new' DESC, created_at DESC, contactID DESC"
        )->fetchAll();
    }

    // Deletes messages an admin has marked as read that are older than the given days.
    // Unread messages are never deleted. Returns the rows deleted.
    public function deleteReadOlderThan(int $days): int
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM contact_messages
             WHERE status = 'read' AND created_at < DATE_SUB(NOW(), INTERVAL ? DAY)"
        );
        $stmt->execute([$days]);
        return $stmt->rowCount();
    }
}
