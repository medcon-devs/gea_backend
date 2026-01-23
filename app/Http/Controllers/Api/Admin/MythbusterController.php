<?php

namespace App\Http\Controllers\Api\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Mythbuster;
use App\Services\CloudinaryService;
use Illuminate\Http\Request;

class MythbusterController extends Controller
{
    public function __construct(private readonly CloudinaryService $cloudinary)
    {
    }

    public function index()
    {
        $query = Mythbuster::query()
            ->with(['categories:id,text,sort_order'])
            ->latest();

        // if ($request->filled('category_id')) {
        //     $categoryId = (int) $request->category_id;
        //     $query->whereHas('categories', fn ($q) => $q->where('categories.id', $categoryId));
        // }

        return ApiResponse::success($query->paginate(15), 'Mythbusters fetched successfully');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'short_desc' => ['required', 'string', 'max:255'],
            'overview' => ['nullable', 'string'],

            // allow URL OR upload
            'video' => ['nullable', 'string', 'max:2048'],
            'thumbnail' => ['nullable', 'string', 'max:2048'],

            'video_file' => ['nullable', 'file', 'mimetypes:video/mp4,video/quicktime,video/x-matroska,video/webm', 'max:512000'],
            'thumbnail_file' => ['nullable', 'image', 'max:10240'],

            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);

        if ($request->hasFile('video_file')) {
            $up = $this->cloudinary->uploadFile($request->file('video_file'), [
                'folder' => 'GEA/mythbusters/'.$validated['title'],
                'resource_type' => 'video',
            ]);
            $validated['video'] = $up['secure_url'] ?? $up['url'] ?? null;
        }

        if ($request->hasFile('thumbnail_file')) {
            $up = $this->cloudinary->uploadFile($request->file('thumbnail_file'), [
                'folder' => 'GEA/mythbusters/'.$validated['title'],
                'resource_type' => 'image',
            ]);
            $validated['thumbnail'] = $up['secure_url'] ?? $up['url'] ?? null;
        }

        $mythbuster = Mythbuster::create([
            'title' => $validated['title'],
            'short_desc' => $validated['short_desc'],
            'overview' => $validated['overview'] ?? null,
            'video' => $validated['video'] ?? null,
            'thumbnail' => $validated['thumbnail'] ?? null,
        ]);

        if (!empty($validated['category_ids'])) {
            $mythbuster->categories()->sync($validated['category_ids']);
        }

        $mythbuster->load(['categories:id,text,sort_order']);

        return ApiResponse::success($mythbuster, 'Mythbuster created successfully', 201);
    }

    public function show(int $id)
    {
        $mythbuster = Mythbuster::with(['categories:id,text,sort_order'])->find($id);

        if (!$mythbuster) {
            return ApiResponse::error('Mythbuster not found', 404);
        }

        return ApiResponse::success($mythbuster, 'Mythbuster fetched successfully');
    }

    public function updatenew(Request $request, int $id)
    {
        $mythbuster = Mythbuster::find($id);
        if (!$mythbuster) {
            return ApiResponse::error('Mythbuster not found', 404);
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'short_desc' => ['sometimes', 'required', 'string', 'max:255'],
            'overview' => ['nullable', 'string'],

            // 'video' => ['nullable', 'string', 'max:2048'],
            // 'thumbnail' => ['nullable', 'string', 'max:2048'],

            'video_file' => ['nullable', 'file', 'mimetypes:video/mp4,video/quicktime,video/x-matroska,video/webm', 'max:512000'],
            'thumbnail_file' => ['nullable', 'image', 'max:10240'],

            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);

        // replace video (delete old) if uploaded
        if ($request->hasFile('video_file')) {
            if (!empty($mythbuster->video)) {
                try { $this->cloudinary->deleteByUrl($mythbuster->video); } catch (\Throwable $e) {}
            }
            $up = $this->cloudinary->uploadFile($request->file('video_file'), [
                'folder' => 'GEA/mythbusters/'.$mythbuster->title,
                'resource_type' => 'video',
            ]);
            $validated['video'] = $up['secure_url'] ?? $up['url'] ?? null;
        }

        // replace thumbnail (delete old) if uploaded
        if ($request->hasFile('thumbnail_file')) {
            if (!empty($mythbuster->thumbnail)) {
                try { $this->cloudinary->deleteByUrl($mythbuster->thumbnail); } catch (\Throwable $e) {}
            }
            $up = $this->cloudinary->uploadFile($request->file('thumbnail_file'), [
                'folder' => 'GEA/mythbusters/'.$mythbuster->title,
                'resource_type' => 'image',
            ]);
            $validated['thumbnail'] = $up['secure_url'] ?? $up['url'] ?? null;
        }

        $mythbuster->update([
            'title' => array_key_exists('title', $validated) ? $validated['title'] : $mythbuster->title,
            'short_desc' => array_key_exists('short_desc', $validated) ? $validated['short_desc'] : $mythbuster->short_desc,
            'overview' => array_key_exists('overview', $validated) ? $validated['overview'] : $mythbuster->overview,
            'video' => array_key_exists('video', $validated) ? $validated['video'] : $mythbuster->video,
            'thumbnail' => array_key_exists('thumbnail', $validated) ? $validated['thumbnail'] : $mythbuster->thumbnail,
        ]);

        if ($request->has('category_ids')) {
            $mythbuster->categories()->sync($validated['category_ids'] ?? []);
        }

        $mythbuster->load(['categories:id,text,sort_order']);

        return ApiResponse::success($mythbuster, 'Mythbuster updated successfully');
    }

    public function destroy(int $id)
    {
        $mythbuster = Mythbuster::find($id);
        if (!$mythbuster) {
            return ApiResponse::error('Mythbuster not found', 404);
        }

        if (!empty($mythbuster->video)) {
            try { $this->cloudinary->deleteByUrl($mythbuster->video); } catch (\Throwable $e) {}
        }
        if (!empty($mythbuster->thumbnail)) {
            try { $this->cloudinary->deleteByUrl($mythbuster->thumbnail); } catch (\Throwable $e) {}
        }

        $mythbuster->delete();

        return ApiResponse::success(null, 'Mythbuster deleted successfully');
    }
}
