<?php

namespace App\Http\Controllers\Api\Doctor;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Reel;
use App\Services\CloudinaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReelController extends Controller
{
    public function __construct(private readonly CloudinaryService $cloudinary) {}

    public function index()
    {
        $reels = Reel::latest()->get();
        return ApiResponse::success($reels, 'Reels fetched successfully', 200);
    }
    // public function index()
    // {
    //     $reels = Reel::latest()->limit(2)->get();

    //     return ApiResponse::success($reels, 'Reels fetched successfully', 200);
    // }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'          => ['required', 'string', 'max:255'],
            'video_file'     => ['required', 'file', 'mimetypes:video/mp4,video/quicktime,video/x-matroska,video/webm', 'max:512000'],
            'thumbnail_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $slug = Str::slug($validated['title']);
        $folder = "GEA/reels/{$slug}";

        // 1) Upload video
        $videoUp = $this->cloudinary->uploadFile($request->file('video_file'), [
            'folder'          => $folder,
            'resource_type'   => 'video',
            'public_id'       => 'video',
            'overwrite'       => true,
            'unique_filename' => false,
            'use_filename'    => true,
        ]);

        $videoUrl = $videoUp['secure_url'] ?? $videoUp['url'] ?? null;
        $videoPublicId = $videoUp['public_id'] ?? null;

        if (!$videoUrl || !$videoPublicId) {
            return ApiResponse::error('Video upload failed', 500);
        }

        // 2) Upload thumbnail (optional) OR derive it from video
        $thumbUrl = null;

        if ($request->hasFile('thumbnail_file')) {
            $thumbUp = $this->cloudinary->uploadFile($request->file('thumbnail_file'), [
                'folder'          => $folder,
                'resource_type'   => 'image',
                'public_id'       => 'thumbnail',
                'overwrite'       => true,
                'unique_filename' => false,
                'use_filename'    => true,
            ]);

            $thumbUrl = $thumbUp['secure_url'] ?? $thumbUp['url'] ?? null;
        } else {
            // Derive thumbnail from the uploaded video public_id
            // Example: https://res.cloudinary.com/<cloud>/video/upload/so_0/<public_id>.jpg
            $thumbUrl = $this->videoThumbnailFromPublicId($videoPublicId);
        }

        $reel = Reel::create([
            'title'     => $validated['title'],
            'video'     => $videoUrl,
            'thumbnail' => $thumbUrl,
        ]);

        return ApiResponse::success($reel, 'Reel created successfully', 201);
    }

    public function show(int $id)
    {
        $reel = Reel::find($id);

        if (!$reel) {
            return ApiResponse::error('Reel not found', 404);
        }

        return ApiResponse::success($reel, 'Reel fetched successfully', 200);
    }

    public function updatenew(Request $request, int $id)
    {
        $reel = Reel::find($id);
        if (!$reel) return ApiResponse::error('Reel not found', 404);

        $validated = $request->validate([
            'title'          => ['nullable', 'string', 'max:255'],
            'video_file'     => ['nullable', 'file', 'mimetypes:video/mp4,video/quicktime,video/x-matroska,video/webm', 'max:512000'],
            'thumbnail_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        // Title change affects folder. We want folder based on NEW title if provided, else keep old.
        $newTitle = $validated['title'] ?? $reel->title;
        $slug = Str::slug($newTitle);
        $folder = "GEA/reels/{$slug}";

        $updates = [];

        // Update title only if provided
        if (array_key_exists('title', $validated)) {
            $updates['title'] = $validated['title'];
        }

        // VIDEO: if new uploaded => delete old => upload new
        if ($request->hasFile('video_file')) {
            if (!empty($reel->video)) {
                try {
                    $this->cloudinary->deleteByUrl($reel->video);
                } catch (\Throwable $e) {
                }
            }

            $videoUp = $this->cloudinary->uploadFile($request->file('video_file'), [
                'folder'          => $folder,
                'resource_type'   => 'video',
                'public_id'       => 'video',
                'overwrite'       => true,
                'unique_filename' => false,
                'use_filename'    => true,
            ]);

            $videoUrl = $videoUp['secure_url'] ?? $videoUp['url'] ?? null;
            $videoPublicId = $videoUp['public_id'] ?? null;

            if (!$videoUrl || !$videoPublicId) {
                return ApiResponse::error('Video upload failed', 500);
            }

            $updates['video'] = $videoUrl;

            // If user did NOT upload a thumbnail, refresh derived thumbnail from the new video
            if (!$request->hasFile('thumbnail_file')) {
                $updates['thumbnail'] = $this->videoThumbnailFromPublicId($videoPublicId);
            }
        }

        // THUMBNAIL: if new uploaded => delete old => upload new
        if ($request->hasFile('thumbnail_file')) {
            if (!empty($reel->thumbnail)) {
                try {
                    $this->cloudinary->deleteByUrl($reel->thumbnail);
                } catch (\Throwable $e) {
                }
            }

            $thumbUp = $this->cloudinary->uploadFile($request->file('thumbnail_file'), [
                'folder'          => $folder,
                'resource_type'   => 'image',
                'public_id'       => 'thumbnail',
                'overwrite'       => true,
                'unique_filename' => false,
                'use_filename'    => true,
            ]);

            $thumbUrl = $thumbUp['secure_url'] ?? $thumbUp['url'] ?? null;

            if (!$thumbUrl) {
                return ApiResponse::error('Thumbnail upload failed', 500);
            }

            $updates['thumbnail'] = $thumbUrl;
        }

        // Important: if no fields provided
        if (empty($updates)) {
            return ApiResponse::success($reel, 'Nothing to update', 200);
        }

        $reel->update($updates);

        return ApiResponse::success($reel, 'Reel updated successfully', 200);
    }

    public function destroy(int $id)
    {
        $reel = Reel::find($id);
        if (!$reel) return ApiResponse::error('Reel not found', 404);

        if (!empty($reel->video)) {
            try {
                $this->cloudinary->deleteByUrl($reel->video);
            } catch (\Throwable $e) {
            }
        }

        if (!empty($reel->thumbnail)) {
            try {
                $this->cloudinary->deleteByUrl($reel->thumbnail);
            } catch (\Throwable $e) {
            }
        }

        $reel->delete();

        return ApiResponse::success(null, 'Reel deleted successfully', 200);
    }

    private function videoThumbnailFromPublicId(string $publicId): string
    {
        // Convert: /video/upload/... => /video/upload/so_0/...
        // Use jpg as thumbnail format
        // This will work as long as the publicId belongs to a video upload.
        $base = rtrim(config('cloudinary.cloud_url') ?? '', '/');

        // If you don't have cloud_url in config, we can generate using existing video URL too.
        // But easiest is: derive from publicId using standard Cloudinary delivery path:
        // https://res.cloudinary.com/<cloud_name>/video/upload/so_0/<public_id>.jpg

        $cloudName = config('cloudinary.cloud_name') ?? env('CLOUDINARY_CLOUD_NAME');

        return "https://res.cloudinary.com/{$cloudName}/video/upload/so_0/{$publicId}.jpg";
    }
}
