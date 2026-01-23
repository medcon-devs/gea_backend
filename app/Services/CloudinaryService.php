<?php

namespace App\Services;

use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CloudinaryService
{
    /**
     * Upload a file to Cloudinary.
     *
     * @param  \Illuminate\Http\UploadedFile|string  $file
     * @param  array  $options
     * @return array
     */
    public function uploadFile(UploadedFile|string $file, array $options = []): array
    {
        // base folder for ALL uploads
        $baseFolder = env('CLOUDINARY_BASE_FOLDER', 'GEA');

        // sensible defaults
        $opts = array_merge([
            'folder'          => $baseFolder,   // default: GEA
            'resource_type'   => 'auto',
            'use_filename'    => true,
            'unique_filename' => true,
            'overwrite'       => false,
        ], $options);

        // always make sure folder is inside GEA
        if (!empty($opts['folder'])) {
            if (
                !str_starts_with($opts['folder'], $baseFolder . '/')
                && $opts['folder'] !== $baseFolder
            ) {
                $opts['folder'] = rtrim($baseFolder, '/') . '/' . ltrim($opts['folder'], '/');
            }
        } else {
            $opts['folder'] = $baseFolder;
        }

        $source = $file instanceof UploadedFile ? $file->getRealPath() : (string) $file;

        $upload = Cloudinary::uploadApi()->upload($source, $opts);

        return [
            'url'           => $upload['url']            ?? null,
            'secure_url'    => $upload['secure_url']     ?? null,
            'public_id'     => $upload['public_id']      ?? null,
            'resource_type' => $upload['resource_type']  ?? ($opts['resource_type'] ?? null),
            'bytes'         => $upload['bytes']          ?? null,
            'width'         => $upload['width']          ?? null,
            'height'        => $upload['height']         ?? null,
            'format'        => $upload['format']         ?? null,
            'duration'      => $upload['duration']       ?? null,   // 👈 for videos
        ];
    }



    /**
     * Delete a file byW its **Cloudinary URL**.
     */
    public function deleteByUrl(string $url): bool
    {
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException('Invalid URL provided.');
        }

        $resourceType = $this->inferResourceTypeFromUrl($url); // image|video|raw
        $publicId     = $this->extractPublicIdFromUrl($url, $resourceType);

        return $this->deleteByPublicId($publicId, $resourceType);
    }

    /**
     * Delete by Cloudinary public_id.
     */
    public function deleteByPublicId(string $publicId, string $resourceType = 'image'): bool
    {
        if (empty($publicId)) {
            throw new InvalidArgumentException('public_id is required for deletion.');
        }

        // ✅ use uploadApi()->destroy instead of destroy()
        $res = Cloudinary::uploadApi()->destroy($publicId, ['resource_type' => $resourceType]);

        return in_array(($res['result'] ?? ''), ['ok', 'not found'], true);
    }

    /**
     * Guess resource_type from the URL
     */
    protected function inferResourceTypeFromUrl(string $url): string
    {
        if (str_contains($url, '/video/upload/')) return 'video';
        if (str_contains($url, '/raw/upload/'))   return 'raw';
        return 'image';
    }

    /**
     * Extract Cloudinary public_id from a delivery URL.
     */
    protected function extractPublicIdFromUrl(string $url, string $resourceType): string
    {
        // strip query
        $clean = explode('?', $url, 2)[0];

        // split after "/{resourceType}/upload/"
        $needle = "/{$resourceType}/upload/";
        $pos = strpos($clean, $needle);
        if ($pos === false) {
            $needle = '/upload/';
            $pos = strpos($clean, $needle);
        }
        if ($pos === false) {
            throw new InvalidArgumentException('Cannot parse Cloudinary URL: upload segment not found.');
        }

        $afterUpload = substr($clean, $pos + strlen($needle));

        $parts = collect(explode('/', $afterUpload))
            ->reject(fn($seg) => Str::startsWith($seg, 'v') && ctype_digit(substr($seg, 1)))
            ->values();

        $path = $parts->implode('/');
        $dot  = strrpos($path, '.');
        return $dot === false ? $path : substr($path, 0, $dot);
    }
}
