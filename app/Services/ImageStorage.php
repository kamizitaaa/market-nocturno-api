<?php

namespace App\Services;

use App\Services\Firebase\FirebaseStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * One place to save and delete images.
 *
 * Uses Firebase Storage when it is configured. If it is not (or if it fails),
 * the image is saved on the local "public" disk, like before.
 */
class ImageStorage
{
    public function __construct(private FirebaseStorage $firebase)
    {
    }

    /**
     * Saves the image and returns the URL to store in the database.
     */
    public function store(UploadedFile $file, string $folder): string
    {
        if ($this->firebase->isEnabled()) {
            try {
                return $this->firebase->upload($file, $folder);
            } catch (Throwable $e) {
                report($e);
            }
        }

        $path = $file->store($folder, 'public');

        return asset('storage/' . $path);
    }

    /**
     * Deletes an image saved by store(). Works for Firebase and local URLs.
     */
    public function delete(?string $url): void
    {
        if (!$url) {
            return;
        }

        try {
            if ($this->firebase->owns($url)) {
                $this->firebase->delete($url);
                return;
            }

            $path = ltrim(str_replace('/storage/', '', (string) parse_url($url, PHP_URL_PATH)), '/');

            if ($path !== '') {
                Storage::disk('public')->delete($path);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
