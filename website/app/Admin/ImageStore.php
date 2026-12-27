<?php

declare(strict_types=1);

namespace App\Admin;

/**
 * Accepts photo uploads. The original file is never kept: its pixels are redrawn into new WebP files
 * with random names, so nothing else hidden in the upload reaches the public folder.
 */
final class ImageStore
{
    public const MAX_BYTES = 8 * 1024 * 1024;
    private const MAX_PIXELS = 25_000_000;
    private const MIN_WIDTH = 480;
    private const WIDTHS = [480, 960, 1600];
    private const TYPES = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'];

    public function __construct(private string $publicDir)
    {
    }

    /**
     * @param array<string, mixed>|null $file one entry of the uploaded files
     * @return array{0: ?string, 1: ?string} stored path without size and extension, or an error
     */
    public function save(?array $file, string $folder): array
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            return [null, 'اختر صورة.'];
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || (int) ($file['size'] ?? 0) > self::MAX_BYTES) {
            return [null, 'حجم الصورة أكبر من 8 ميجابايت.'];
        }
        $path = (string) ($file['tmp_name'] ?? '');
        if ($error !== UPLOAD_ERR_OK || !$this->isUpload($path)) {
            return [null, 'لم يكتمل رفع الصورة. أعد المحاولة.'];
        }
        $type = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $size = @getimagesize($path);
        if (!isset(self::TYPES[$type]) || $size === false || $size['mime'] !== $type) {
            return [null, 'الملف ليس صورة JPG أو PNG أو WebP.'];
        }
        if ($size[0] < self::MIN_WIDTH) {
            return [null, 'عرض الصورة أقل من ' . self::MIN_WIDTH . ' بكسل.'];
        }
        if ($size[0] * $size[1] > self::MAX_PIXELS) {
            return [null, 'أبعاد الصورة كبيرة جدًا. صغّرها إلى 25 ميجابكسل أو أقل.'];
        }
        $image = @(self::TYPES[$type])($path);
        if (!$image instanceof \GdImage) {
            return [null, 'تعذّرت قراءة الصورة. جرّب حفظها من جديد.'];
        }

        $image = $this->upright($image, $path, $type);
        $base = 'uploads/' . $folder . '/' . bin2hex(random_bytes(12));
        $directory = dirname($this->publicDir . '/' . $base);
        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            return [null, 'مجلد الصور غير قابل للكتابة. راجع صلاحيات مجلد uploads.'];
        }
        foreach (self::WIDTHS as $width) {
            // Small originals keep their size, so they are not blurred by enlarging.
            $target = min($width, imagesx($image));
            $copy = imagecreatetruecolor($target, max(1, (int) round(imagesy($image) * $target / imagesx($image))));
            imagefill($copy, 0, 0, (int) imagecolorallocate($copy, 255, 255, 255));
            imagecopyresampled($copy, $image, 0, 0, 0, 0, $target, imagesy($copy), imagesx($image), imagesy($image));
            if (!@imagewebp($copy, $this->publicDir . '/' . $base . '-' . $width . '.webp', 80)) {
                $this->remove($base);

                return [null, 'تعذّر حفظ الصورة. راجع صلاحيات مجلد uploads.'];
            }
        }

        return [$base, null];
    }

    /** Deletes only files this class created; seeded photos are shared and stay. */
    public function remove(?string $base): void
    {
        if ($base === null || preg_match('#^uploads/[a-z-]+/[a-f0-9]{24}$#', $base) !== 1) {
            return;
        }
        foreach (self::WIDTHS as $width) {
            @unlink($this->publicDir . '/' . $base . '-' . $width . '.webp');
        }
    }

    private function isUpload(string $path): bool
    {
        return is_uploaded_file($path) || (PHP_SAPI === 'cli' && is_file($path));
    }

    /** Phones store portrait photos sideways and note the rotation in EXIF. */
    private function upright(\GdImage $image, string $path, string $type): \GdImage
    {
        if ($type !== 'image/jpeg' || !function_exists('exif_read_data')) {
            return $image;
        }
        $angle = match ((int) (@exif_read_data($path)['Orientation'] ?? 1)) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };
        $rotated = $angle === 0 ? $image : imagerotate($image, $angle, 0);

        return $rotated instanceof \GdImage ? $rotated : $image;
    }
}
