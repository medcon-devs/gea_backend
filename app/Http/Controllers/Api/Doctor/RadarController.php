<?php

namespace App\Http\Controllers\Api\Doctor;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Radar;
use App\Models\Category;
use App\Services\CloudinaryService;
use Illuminate\Http\Request;

class RadarController extends Controller
{
    public function __construct(
        private readonly CloudinaryService $cloudinary
    ) {}

    /**
     * List radars
     * return: id, banner, title, published_at, categories (strings)
     */
    public function index()
    {
        $radars = Radar::query()
            ->select(['id', 'banner', 'title', 'published_at','content'])
            ->with(['categories:id,text'])
            ->latest('published_at')
            ->paginate(15);

        // format categories as string array
        $radars->getCollection()->transform(function ($radar) {
            return [
                'id' => $radar->id,
                'banner' => $radar->banner,
                'title' => $radar->title,
                'content' => "",
                // 'content' => $radar->content,
                'source_url' => $radar->source_url,
                'published_at' => optional($radar->published_at)->toDateString(),
                'categories' => $radar->categories->pluck('text')->values(),
            ];
        });

        return ApiResponse::success($radars, 'Radars fetched successfully');
    }

    /**
     * Store radar
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'], // HTML
            'published_at' => ['nullable', 'date'],
            'source_url' => ['nullable', 'url', 'max:2048'], 
            'banner' => ['nullable', 'string', 'max:2048'],
            'banner_file' => ['nullable', 'image', 'max:10240'],

            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);

        // upload banner if file provided
        if ($request->hasFile('banner_file')) {
            $up = $this->cloudinary->uploadFile(
                $request->file('banner_file'),
                [
                    'folder' => 'GEA/radar/' . $validated['title'],
                    'resource_type' => 'image',
                ]
            );

            $validated['banner'] = $up['secure_url'] ?? $up['url'] ?? null;
        }

        $radar = Radar::create([
            'title' => $validated['title'],
            'content' => $validated['content'],
            'source_url' => $validated['source_url'] ?? null,
            'banner' => $validated['banner'] ?? null,
            'published_at' => $validated['published_at'] ?? null,
        ]);

        if (!empty($validated['category_ids'])) {
            $radar->categories()->sync($validated['category_ids']);
        }

        return ApiResponse::success(
            $radar->load(['categories:id,text']),
            'Radar created successfully',
            201
        );
    }

    /**
     * Show single radar
     */
    // public function show(int $id)
    // {
    //     $radar = Radar::with(['categories:id,text'])->find($id);

    //     if (!$radar) {
    //         return ApiResponse::error('Radar not found', 404);
    //     }

    //     return ApiResponse::success([
    //         'id' => $radar->id,
    //         'banner' => $radar->banner,
    //         'title' => $radar->title,
    //         'content' => $radar->content,
    //         'published_at' => optional($radar->published_at)->toDateString(),
    //         'categories' => $radar->categories->pluck('text')->values(),
    //     ], 'Radar fetched successfully');
    // }

    public function show(int $id)
{
    $radar = Radar::with(['categories:id,text'])->find($id);

    if (!$radar) {
        return ApiResponse::error('Radar not found', 404);
    }

    $categoryIds = $radar->categories->pluck('id')->values();

    // 1) Related by same categories
    $related = Radar::query()
        ->select(['id', 'title', 'banner', 'published_at','source_url'])
        ->where('id', '!=', $radar->id)
        ->when($categoryIds->isNotEmpty(), function ($q) use ($categoryIds) {
            $q->whereHas('categories', fn ($qq) => $qq->whereIn('categories.id', $categoryIds));
        })
        ->with(['categories:id,text']) // optional, remove if you don't want categories in related
        ->latest('published_at')
        ->limit(3)
        ->get();

    // 2) Fill remaining with random (exclude current + already selected)
    if ($related->count() < 3) {
        $needed = 3 - $related->count();

        $fill = Radar::query()
            ->select(['id', 'title', 'banner', 'published_at','source_url'])
            ->where('id', '!=', $radar->id)
            ->whereNotIn('id', $related->pluck('id'))
            ->inRandomOrder()
            ->limit($needed)
            ->get();

        $related = $related->concat($fill)->values();
    }

    return ApiResponse::success([
        'id' => $radar->id,
        'banner' => $radar->banner,
        'title' => $radar->title,
        'content' => $radar->content,
        'published_at' => optional($radar->published_at)->toDateString(),
        'categories' => $radar->categories->pluck('text')->values(),
        'source_url' => $radar->source_url,
        'related_articles' => $related->map(function ($r) {
            return [
                'id' => $r->id,
                'title' => $r->title,
                'banner' => $r->banner,
                'published_at' => optional($r->published_at)->toDateString(),
                // if you want related categories as strings:
                // 'categories' => $r->categories?->pluck('text')->values() ?? [],
            ];
        })->values(),
    ], 'Radar fetched successfully');
}


    /**
     * Update radar
     */
    public function updateById(Request $request, int $id)
    {
        $radar = Radar::find($id);
        if (!$radar) {
            return ApiResponse::error('Radar not found', 404);
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'content' => ['sometimes', 'required', 'string'],
            'published_at' => ['nullable', 'date'],
            'source_url' => ['nullable', 'url', 'max:2048'],
            'banner_file' => ['nullable', 'image', 'max:10240'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);

        // replace banner if new uploaded
        if ($request->hasFile('banner_file')) {
            if (!empty($radar->banner)) {
                try { $this->cloudinary->deleteByUrl($radar->banner); } catch (\Throwable $e) {}
            }

            $up = $this->cloudinary->uploadFile(
                $request->file('banner_file'),
                [
                    'folder' => 'GEA/radar/' . ($validated['title'] ?? $radar->title),
                    'resource_type' => 'image',
                ]
            );

            $validated['banner'] = $up['secure_url'] ?? $up['url'] ?? null;
        }

        $radar->update([
            'title' => $validated['title'] ?? $radar->title,
            'content' => $validated['content'] ?? $radar->content,
            'source_url' => array_key_exists('source_url', $validated) ? $validated['source_url'] : $radar->source_url,
            'banner' => $validated['banner'] ?? $radar->banner,
            'published_at' => array_key_exists('published_at', $validated)
                ? $validated['published_at']
                : $radar->published_at,
        ]);

        if ($request->has('category_ids')) {
            $radar->categories()->sync($validated['category_ids'] ?? []);
        }

        return ApiResponse::success(
            $radar->load(['categories:id,text']),
            'Radar updated successfully'
        );
    }

    /**
     * Delete radar
     */
    public function destroy(int $id)
    {
        $radar = Radar::find($id);
        if (!$radar) {
            return ApiResponse::error('Radar not found', 404);
        }

        if (!empty($radar->banner)) {
            try { $this->cloudinary->deleteByUrl($radar->banner); } catch (\Throwable $e) {}
        }

        $radar->delete();

        return ApiResponse::success(null, 'Radar deleted successfully');
    }


    public function RadarsCats()
    {
        $categories = Category::query()
            ->select(['id', 'text', 'sort_order'])
            ->whereHas('radars') // only used in radars
            ->orderBy('sort_order')
            ->orderBy('text')
            ->get();

        return ApiResponse::success($categories, 'Radar categories fetched successfully');
    }
}
