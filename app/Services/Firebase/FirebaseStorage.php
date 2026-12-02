<?php

namespace App\Services\Firebase;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Uploads and deletes images in Firebase Storage (Google Cloud Storage).
 *
 * The app never writes to Firebase directly. Laravel checks the Sanctum session
 * and validates the file first, then uploads it with the service account.
 * Public read access comes from the rules in firebase/storage.rules.
 */
class FirebaseStorage
{
    private const SCOPE = 'https://www.googleapis.com/auth/devstorage.read_write';

    // Matches https://firebasestorage.googleapis.com/v0/b/{bucket}/o/{object}?alt=media
    private const URL_PATTERN = '#^https://firebasestorage\.googleapis\.com/v0/b/([^/]+)/o/([^?]+)#';

    public function __construct(private GoogleAuth $auth)
    {
    }

    public function isEnabled(): bool
    {
        return (bool) config('firebase.storage_enabled')
            && (bool) config('firebase.storage_bucket')
            && $this->auth->hasCredentials();
    }

    /**
     * Uploads the file and returns its public URL.
     */
    public function upload(UploadedFile $file, string $folder): string
    {
        $bucket = (string) config('firebase.storage_bucket');
        $extension = $file->extension() ?: 'jpg';
        $object = trim($folder, '/') . '/' . Str::uuid() . '.' . $extension;
        $mime = $file->getMimeType() ?: 'application/octet-stream';

        $response = Http::withToken($this->auth->accessToken(self::SCOPE))
            ->timeout(30)
            ->withBody((string) file_get_contents($file->getRealPath()), $mime)
            ->post("https://storage.googleapis.com/upload/storage/v1/b/{$bucket}/o?uploadType=media&name=" . rawurlencode($object));

        if (!$response->successful()) {
            throw new RuntimeException('Firebase Storage upload failed (HTTP ' . $response->status() . ').');
        }

        return $this->publicUrl($bucket, $object);
    }

    /**
     * True when the URL points to a file in Firebase Storage.
     */
    public function owns(?string $url): bool
    {
        return $this->parseUrl($url) !== null;
    }

    public function delete(?string $url): void
    {
        $parsed = $this->parseUrl($url);
        if ($parsed === null) {
            return;
        }

        [$bucket, $object] = $parsed;

        // A 404 means the file is already gone, so the result does not matter.
        Http::withToken($this->auth->accessToken(self::SCOPE))
            ->timeout(15)
            ->delete("https://storage.googleapis.com/storage/v1/b/{$bucket}/o/" . rawurlencode($object));
    }

    public function publicUrl(string $bucket, string $object): string
    {
        return "https://firebasestorage.googleapis.com/v0/b/{$bucket}/o/" . rawurlencode($object) . '?alt=media';
    }

    /**
     * @return array{0:string,1:string}|null [bucket, object name]
     */
    private function parseUrl(?string $url): ?array
    {
        if (!$url || preg_match(self::URL_PATTERN, $url, $matches) !== 1) {
            return null;
        }

        $object = rawurldecode($matches[2]);

        return $object === '' ? null : [$matches[1], $object];
    }
}
