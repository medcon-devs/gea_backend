<?php

namespace App\Http\Controllers\Api\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Reel;
use App\Services\CloudinaryService;
use Illuminate\Http\Request;

class ReelController extends Controller
{
    public function __construct(private readonly CloudinaryService $cloudinary)
    {
    }

    public function index()
    {
        // $perPage = (int) $request->get('per_page', 20);
        // $perPage = $perPage > 0 ? min($perPage, 100) : 20;

        $reels = Reel::get();

        return ApiResponse::success($reels, 'Reels fetched successfully', 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            // 'video' => ['nullable', 'string', 'max:2048'],
            'video_file' => ['nullable', 'file', 'mimetypes:video/mp4,video/quicktime,video/x-matroska,video/webm', 'max:512000'],
        ]);

        if ($request->hasFile('video_file')) {
            $up = $this->cloudinary->uploadFile($request->file('video_file'), [
                'folder' => 'GEA/reels',
                'resource_type' => 'video',
            ]);
            $validated['video'] = $up['secure_url'] ?? $up['url'] ?? null;
        }

        if (empty($validated['video'])) {
            return ApiResponse::error('video or video_file is required', 422);
        }

        $reel = Reel::create([
            'video' => $validated['video'],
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

        if (!$reel) {
            return ApiResponse::error('Reel not found', 404);
        }

        $validated = $request->validate([
            // 'video' => ['nullable', 'string', 'max:2048'],
            'video_file' => ['nullable', 'file', 'mimetypes:video/mp4,video/quicktime,video/x-matroska,video/webm', 'max:512000'],
        ]);

        // If new file uploaded: delete old cloudinary url and upload new
        if ($request->hasFile('video_file')) {
            if (!empty($reel->video)) {
                try { $this->cloudinary->deleteByUrl($reel->video); } catch (\Throwable $e) {}
            }

            $up = $this->cloudinary->uploadFile($request->file('video_file'), [
                'folder' => 'GEA/reels',
                'resource_type' => 'video',
            ]);
            $validated['video'] = $up['secure_url'] ?? $up['url'] ?? null;
        }

        // If user sent "video" as URL directly, you can decide if you want to delete old one.
        // Usually we DO NOT delete old one because it may not be a Cloudinary URL.
        if (!array_key_exists('video', $validated) || empty($validated['video'])) {
            return ApiResponse::error('video or video_file is required', 422);
        }

        $reel->update([
            'video' => $validated['video'],
        ]);

        return ApiResponse::success($reel, 'Reel updated successfully', 200);
    }

    public function destroy(int $id)
    {
        $reel = Reel::find($id);

        if (!$reel) {
            return ApiResponse::error('Reel not found', 404);
        }

        if (!empty($reel->video)) {
            try { $this->cloudinary->deleteByUrl($reel->video); } catch (\Throwable $e) {}
        }

        $reel->delete();

        return ApiResponse::success(null, 'Reel deleted successfully', 200);
    }
}
