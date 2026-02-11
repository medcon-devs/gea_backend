<?php

namespace App\Http\Controllers\Api\Doctor;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Mythbuster;
use App\Models\Category;
use App\Services\CloudinaryService;
use Illuminate\Http\Request;

class MythbusterController extends Controller
{
    public function __construct(private readonly CloudinaryService $cloudinary) {}

    // public function index()
    // {
    //     $query = Mythbuster::query()
    //         ->with(['categories:id,text,sort_order'])
    //         ->latest();

    //     // if ($request->filled('category_id')) {
    //     //     $categoryId = (int) $request->category_id;
    //     //     $query->whereHas('categories', fn ($q) => $q->where('categories.id', $categoryId));
    //     // }

    //     return ApiResponse::success($query->paginate(15), 'Mythbusters fetched successfully');
    // }
    public function index()
    {
        $mythbusters = Mythbuster::query()
            ->select(['id', 'title', 'small_thumbnail','video'])
            ->with(['categories:id,text'])
            ->latest()
            ->paginate(15);

        // transform paginated collection
        $mythbusters->getCollection()->transform(function ($item) {
            return [
                'id' => $item->id,
                'title' => $item->title,
                'small_thumbnail' => $item->small_thumbnail,
                'video'=>$item->video,
                'categories' => $item->categories->pluck('text')->values(),
            ];
        });

        return ApiResponse::success($mythbusters, 'Mythbusters fetched successfully');
    }



    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'short_desc' => ['required', 'string', 'max:255'],
            'overview' => ['nullable', 'string'],

            'video_file' => ['nullable', 'file', 'mimetypes:video/mp4,video/quicktime,video/x-matroska,video/webm', 'max:512000'],
            'small_thumbnail_file' => ['nullable', 'image', 'max:10240'],
            'big_thumbnail_file' => ['nullable', 'image', 'max:10240'],

            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);

        $folder = 'GEA/mythbusters/' . $validated['title'];

        if ($request->hasFile('video_file')) {
            $up = $this->cloudinary->uploadFile($request->file('video_file'), [
                'folder' => $folder,
                'resource_type' => 'video',
            ]);
            $validated['video'] = $up['secure_url'] ?? $up['url'] ?? null;
        }

        if ($request->hasFile('small_thumbnail_file')) {
            $up = $this->cloudinary->uploadFile($request->file('small_thumbnail_file'), [
                'folder' => $folder,
                'resource_type' => 'image',
            ]);
            $validated['small_thumbnail'] = $up['secure_url'] ?? $up['url'] ?? null;
        }

        if ($request->hasFile('big_thumbnail_file')) {
            $up = $this->cloudinary->uploadFile($request->file('big_thumbnail_file'), [
                'folder' => $folder,
                'resource_type' => 'image',
            ]);
            $validated['big_thumbnail'] = $up['secure_url'] ?? $up['url'] ?? null;
        }

        $mythbuster = Mythbuster::create([
            'title' => $validated['title'],
            'short_desc' => $validated['short_desc'],
            'overview' => $validated['overview'] ?? null,
            'video' => $validated['video'] ?? null,
            'small_thumbnail' => $validated['small_thumbnail'] ?? null,
            'big_thumbnail' => $validated['big_thumbnail'] ?? null,
        ]);

        if (!empty($validated['category_ids'])) {
            $mythbuster->categories()->sync($validated['category_ids']);
        }

        return ApiResponse::success(
            $mythbuster->load(['categories:id,text,sort_order']),
            'Mythbuster created successfully',
            201
        );
    }


    // public function show(int $id)
    // {
    //     $mythbuster = Mythbuster::with(['categories:id,text,sort_order'])->find($id);

    //     if (!$mythbuster) {
    //         return ApiResponse::error('Mythbuster not found', 404);
    //     }

    //     return ApiResponse::success($mythbuster, 'Mythbuster fetched successfully');
    // }

    public function show(int $id)
{
    $mythbuster = Mythbuster::with(['categories:id,text,sort_order'])->find($id);

    if (!$mythbuster) {
        return ApiResponse::error('Mythbuster not found', 404);
    }

    // 1) Get next mythbusters by id (prefer 3,4 if current is 2)
    $upNext = Mythbuster::query()
        ->select(['id', 'title', 'small_thumbnail'])
        ->where('id', '>', $id)
        ->orderBy('id')
        ->limit(2)
        ->get();

    // 2) If not enough, fill with any other mythbusters except current and already selected
    if ($upNext->count() < 2) {
        $needed = 2 - $upNext->count();

        $fill = Mythbuster::query()
            ->select(['id', 'title', 'small_thumbnail'])
            ->where('id', '!=', $id)
            ->whereNotIn('id', $upNext->pluck('id'))
            ->inRandomOrder()
            ->limit($needed)
            ->get();

        $upNext = $upNext->concat($fill)->values();
    }

    return ApiResponse::success([
        'mythbuster' => $mythbuster,
        'up_next' => $upNext,
    ], 'Mythbuster fetched successfully');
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

            'video_file' => ['nullable', 'file', 'mimetypes:video/mp4,video/quicktime,video/x-matroska,video/webm', 'max:512000'],
            'small_thumbnail_file' => ['nullable', 'image', 'max:10240'],
            'big_thumbnail_file' => ['nullable', 'image', 'max:10240'],

            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);

        $folder = 'GEA/mythbusters/' . ($validated['title'] ?? $mythbuster->title);

        if ($request->hasFile('video_file')) {
            try {
                $this->cloudinary->deleteByUrl($mythbuster->video);
            } catch (\Throwable $e) {
            }
            $up = $this->cloudinary->uploadFile($request->file('video_file'), [
                'folder' => $folder,
                'resource_type' => 'video',
            ]);
            $validated['video'] = $up['secure_url'] ?? $up['url'] ?? null;
        }

        if ($request->hasFile('small_thumbnail_file')) {
            try {
                $this->cloudinary->deleteByUrl($mythbuster->small_thumbnail);
            } catch (\Throwable $e) {
            }
            $up = $this->cloudinary->uploadFile($request->file('small_thumbnail_file'), [
                'folder' => $folder,
                'resource_type' => 'image',
            ]);
            $validated['small_thumbnail'] = $up['secure_url'] ?? $up['url'] ?? null;
        }

        if ($request->hasFile('big_thumbnail_file')) {
            try {
                $this->cloudinary->deleteByUrl($mythbuster->big_thumbnail);
            } catch (\Throwable $e) {
            }
            $up = $this->cloudinary->uploadFile($request->file('big_thumbnail_file'), [
                'folder' => $folder,
                'resource_type' => 'image',
            ]);
            $validated['big_thumbnail'] = $up['secure_url'] ?? $up['url'] ?? null;
        }

        $mythbuster->update([
            'title' => $validated['title'] ?? $mythbuster->title,
            'short_desc' => $validated['short_desc'] ?? $mythbuster->short_desc,
            'overview' => array_key_exists('overview', $validated) ? $validated['overview'] : $mythbuster->overview,
            'video' => $validated['video'] ?? $mythbuster->video,
            'small_thumbnail' => $validated['small_thumbnail'] ?? $mythbuster->small_thumbnail,
            'big_thumbnail' => $validated['big_thumbnail'] ?? $mythbuster->big_thumbnail,
        ]);

        if ($request->has('category_ids')) {
            $mythbuster->categories()->sync($validated['category_ids'] ?? []);
        }

        return ApiResponse::success(
            $mythbuster->load(['categories:id,text,sort_order']),
            'Mythbuster updated successfully'
        );
    }


    public function destroy(int $id)
    {
        $mythbuster = Mythbuster::find($id);
        if (!$mythbuster) {
            return ApiResponse::error('Mythbuster not found', 404);
        }

        foreach (['video', 'small_thumbnail', 'big_thumbnail'] as $field) {
            if (!empty($mythbuster->{$field})) {
                try {
                    $this->cloudinary->deleteByUrl($mythbuster->{$field});
                } catch (\Throwable $e) {
                }
            }
        }

        $mythbuster->delete();

        return ApiResponse::success(null, 'Mythbuster deleted successfully');
    }

    public function CatsMyth()
    {
        $categories = Category::query()
            ->select(['id', 'text', 'sort_order'])
            ->whereHas('mythbusters') // only categories used in mythbusters
            ->orderBy('sort_order')
            ->orderBy('text')
            ->get();

        return ApiResponse::success($categories, 'Mythbuster categories fetched successfully');
    }

}
