<?php

namespace App\Service;

use App\Repository\NewsRepository;
use PDOException;

// Validation, image upload handling, and storage rules for news posts.
final class NewsService
{
    private const MAX_IMAGE_BYTES = 3 * 1024 * 1024;
    // Dimension limits keep uploads sharp and shaped like the homepage news card.
    private const MIN_WIDTH = 600;
    private const MIN_HEIGHT = 300;
    private const MAX_SIDE = 4000;
    private const MIN_RATIO = 4 / 3;
    private const MAX_RATIO = 21 / 9;
    private const IMAGE_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    public function __construct(private NewsRepository $news)
    {
    }

    public function latest(int $limit): array
    {
        return $this->news->latest($limit);
    }

    // Validate and store a post with an optional $_FILES image entry.
    // Returns error messages; an empty list means the post was created.
    public function create(string $title, string $body, ?array $image): array
    {
        $errors = [];
        if (strlen($title) < 3 || strlen($title) > 150) {
            $errors[] = 'Enter a headline between 3 and 150 characters.';
        }
        if (strlen($body) < 10 || strlen($body) > 5000) {
            $errors[] = 'The text must be between 10 and 5000 characters.';
        }

        $hasImage = $image !== null && ($image['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $extension = null;
        if ($hasImage) {
            [$extension, $imageError] = $this->checkImage($image);
            if ($imageError) {
                $errors[] = $imageError;
            }
        }
        if ($errors) {
            return $errors;
        }

        $fileName = null;
        try {
            if ($hasImage) {
                $fileName = $this->storeImage($image['tmp_name'], $extension);
                if (!$fileName) {
                    return ['The image could not be saved. Please try again.'];
                }
            }
            $this->news->create($title, $body, $fileName);
            return [];
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            if ($fileName) {
                @unlink(self::uploadDir() . '/' . $fileName);
            }
            return ['The news post could not be saved right now.'];
        }
    }

    // Returns an error message, or null when the post (and its image) was deleted.
    public function delete(?int $id): ?string
    {
        if (!$id) {
            return 'Invalid news post.';
        }

        try {
            $post = $this->news->find($id);
            if (!$post) {
                return 'News post not found.';
            }
            $this->news->delete($id);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return 'Could not delete the news post.';
        }

        if ($post['image_path']) {
            @unlink(self::uploadDir() . '/' . basename($post['image_path']));
        }
        return null;
    }

    public static function uploadDir(): string
    {
        return dirname(__DIR__, 2) . '/assets/uploads/news';
    }

    // Returns [extension, error]; the type is detected from file contents, not the client's claim.
    private function checkImage(array $image): array
    {
        $upload = $image['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($upload === UPLOAD_ERR_INI_SIZE || $upload === UPLOAD_ERR_FORM_SIZE) {
            return [null, 'The image is too large (max 3 MB).'];
        }
        if ($upload !== UPLOAD_ERR_OK || !is_uploaded_file($image['tmp_name'])) {
            return [null, 'The image upload failed. Please try again.'];
        }
        if (filesize($image['tmp_name']) > self::MAX_IMAGE_BYTES) {
            return [null, 'The image is too large (max 3 MB).'];
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($image['tmp_name']);
        $size = @getimagesize($image['tmp_name']);
        if (!isset(self::IMAGE_TYPES[$mime]) || $size === false) {
            return [null, 'Upload a JPG, PNG, GIF, or WebP image.'];
        }

        [$width, $height] = $size;
        if ($width < self::MIN_WIDTH || $height < self::MIN_HEIGHT) {
            return [null, 'The image is too small (at least ' . self::MIN_WIDTH . 'x' . self::MIN_HEIGHT . ' px).'];
        }
        if ($width > self::MAX_SIDE || $height > self::MAX_SIDE) {
            return [null, 'The image is too large (at most ' . self::MAX_SIDE . ' px on each side).'];
        }
        $ratio = $width / $height;
        if ($ratio < self::MIN_RATIO || $ratio > self::MAX_RATIO) {
            return [null, 'Use a landscape image with a shape between 4:3 and 21:9 so it fits the news card.'];
        }
        return [self::IMAGE_TYPES[$mime], null];
    }

    private function storeImage(string $tmpName, string $extension): ?string
    {
        $dir = self::uploadDir();
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }

        $fileName = bin2hex(random_bytes(12)) . '.' . $extension;
        return move_uploaded_file($tmpName, $dir . '/' . $fileName) ? $fileName : null;
    }
}
