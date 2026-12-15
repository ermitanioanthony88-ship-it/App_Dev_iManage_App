<?php
namespace App\Core;

final class ProfilePhotoStorage
{
    public static function store(array $upload): string
    {
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \InvalidArgumentException('The profile photo could not be uploaded.');
        }
        if (($upload['size'] ?? 0) < 1
            || $upload['size'] > 2 * 1024 * 1024
            || !is_uploaded_file($upload['tmp_name'] ?? '')) {
            throw new \InvalidArgumentException('Choose an image smaller than 2 MB.');
        }
        $imageInfo = @getimagesize($upload['tmp_name']);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!$imageInfo
            || !isset($extensions[$mime])
            || $imageInfo[0] > 4096
            || $imageInfo[1] > 4096
            || $imageInfo[0] * $imageInfo[1] > 16000000) {
            throw new \InvalidArgumentException(
                'Choose a JPG, PNG, or WebP image up to 4096 px per side and 16 megapixels.'
            );
        }
        $relative = 'uploads/profile/' . bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        $directory = dirname(__DIR__, 2) . '/public/uploads/profile';
        if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new \RuntimeException('Profile photo storage is unavailable.');
        }
        if (!move_uploaded_file($upload['tmp_name'], $directory . '/' . basename($relative))) {
            throw new \RuntimeException('The profile photo could not be stored.');
        }
        return $relative;
    }

    public static function delete(?string $relative): void
    {
        if (!$relative || !preg_match('#^uploads/profile/[a-f0-9]{32}\.(?:jpg|png|webp)$#D', $relative)) {
            return;
        }
        $path = dirname(__DIR__, 2) . '/public/' . $relative;
        if (is_file($path) && !unlink($path)) {
            error_log('Could not remove old profile photo: ' . $path);
        }
    }
}
