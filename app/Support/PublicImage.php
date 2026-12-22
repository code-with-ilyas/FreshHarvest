<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Public image storage — the proven Jalil Traders / Hospital pattern.
 *
 * Uploaded public images (shop logo, later product photos) are stored
 * directly under public/uploads/... and their URLs are built with asset(),
 * i.e. from the CURRENT REQUEST host. This means:
 *
 *  - No `storage:link` symlink is needed, so images keep working even when
 *    the symlink is missing or stale.
 *  - Images load on whatever host the site is opened from (Laragon .test
 *    domain, localhost, 127.0.0.1:8000, LAN IP, production domain), even
 *    when APP_URL in .env names a different host.
 */
class PublicImage
{
    public const UPLOADS_PREFIX = 'uploads/';

    /**
     * Store an uploaded image under public/uploads/{folder} and return the
     * public-relative path to save in the database.
     */
    public static function store(UploadedFile $file, string $folder, ?string $prefix = null, string $errorKey = 'photo'): string
    {
        // An invalid upload (e.g. PHP size limit hit, temp file vanished, or
        // an empty Windows temp path) must surface as a friendly validation
        // error, never a 500 "Path must not be empty".
        $tempPath = $file->getRealPath() ?: $file->getPathname();
        if (! $file->isValid() || $tempPath === '' || ! is_file($tempPath)) {
            throw ValidationException::withMessages([
                $errorKey => 'The uploaded image could not be read. Please try again.',
            ]);
        }

        $folder = trim($folder, '/');
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');
        $filename = ($prefix ? Str::slug($prefix).'-' : '').Str::random(16).'.'.$extension;

        $dir = public_path(self::UPLOADS_PREFIX.$folder);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $file->move($dir, $filename);

        return self::UPLOADS_PREFIX.$folder.'/'.$filename;
    }

    /**
     * Browser URL for a stored image path, built from the request host.
     * Returns null when there is no path or the file no longer exists, so
     * callers can fall back to the clean text/initials branding.
     */
    public static function url(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $path = ltrim(str_replace('\\', '/', trim($path)), '/');

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        if (Str::startsWith($path, self::UPLOADS_PREFIX)) {
            return is_file(public_path($path)) ? asset($path) : null;
        }

        return is_file(public_path(self::UPLOADS_PREFIX.$path))
            ? asset(self::UPLOADS_PREFIX.$path)
            : null;
    }

    /** Delete a stored image from public/uploads (missing files are fine). */
    public static function delete(?string $path): void
    {
        if ($path === null || trim($path) === '') {
            return;
        }

        $path = ltrim(str_replace('\\', '/', trim($path)), '/');

        if (! Str::startsWith($path, self::UPLOADS_PREFIX)) {
            $path = self::UPLOADS_PREFIX.$path;
        }

        $full = public_path($path);
        if (is_file($full)) {
            File::delete($full);
        }
    }
}
