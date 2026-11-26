<?php

namespace App\Repository;

use PDO;

// Persistence for admin-created news posts.
final class NewsRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function create(string $title, string $body, ?string $imagePath): void
    {
        $this->pdo->prepare('INSERT INTO news_posts (title, body, image_path) VALUES (?, ?, ?)')
            ->execute([$title, $body, $imagePath]);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT newsID, title, body, image_path, created_at FROM news_posts WHERE newsID = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function delete(int $id): void
    {
        $this->pdo->prepare('DELETE FROM news_posts WHERE newsID = ?')->execute([$id]);
    }

    public function latest(int $limit): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT newsID, title, body, image_path, created_at
             FROM news_posts ORDER BY created_at DESC, newsID DESC LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
