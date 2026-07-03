<?php

namespace App\Http\Controllers\Api\Doctor\Courses;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Services\CloudinaryService;
use Illuminate\Http\Request;
use App\Models\Course;
use Illuminate\Support\Str;

class ModuleController extends Controller
{
    protected CloudinaryService $cloudinary;

    public function __construct(CloudinaryService $cloudinary)
    {
        $this->cloudinary = $cloudinary;
    }

    /**
     * Cloudinary folder: GEA/Courses/{course_slug}/Modules/
     */
    protected function moduleFolder(Course $course): string
    {
        return 'Courses/' . Str::slug($course->title) . '/Modules';
    }

    protected function deleteIfExists(?string $url): void
    {
        if (! $url) return;

        try {
            $this->cloudinary->deleteByUrl($url);
        } catch (\Throwable $e) {
            // optional log
        }
    }

    /**
     * GET /api/modules?course_id=1
     */
    public function index()
    {
        $request = request();
        $query = Module::query();

        if ($request->filled('course_id')) {
            $query->where('course_id', $request->integer('course_id'));
        }

        $modules = $query
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return ApiResponse::success($modules, 'Modules fetched successfully');
    }

    public function indexByCourse(Request $request)
    {
        try {
            $validated = $request->validate([
                'course_id' => 'required|integer|exists:courses,id',
            ]);

            $modules = Module::where('course_id', (int) $validated['course_id'])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            return ApiResponse::success($modules, 'Modules fetched successfully');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * POST /api/modules
     * multipart/form-data:
     * - course_id (required)
     * - title (required)
     * - description (optional)
     * - video (optional)
     * - thumbnail (optional)
     * - sort_order (optional)
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'course_id'    => 'required|integer|exists:courses,id',
                'title'        => 'required|string',
                'description'  => 'nullable|string',

                'video'        => 'nullable|file|mimetypes:video/mp4,video/quicktime,video/x-msvideo,video/x-matroska,video/webm|max:204800',
                'thumbnail'    => 'nullable|file|image|max:8192',
                'sort_order'   => 'nullable|integer',
            ]);

            $course = Course::findOrFail($validated['course_id']);
            $folder = $this->moduleFolder($course);

            $videoUrl = null;
            $length   = null;
            $thumbUrl = null;

            if ($request->hasFile('video')) {
                $upload = $this->cloudinary->uploadFile(
                    $request->file('video'),
                    [
                        'folder'        => $folder,
                        'resource_type' => 'video',
                    ]
                );

                $videoUrl = $upload['secure_url'] ?? $upload['url'] ?? null;
                $length   = $upload['duration'] ?? null;
            }

            if ($request->hasFile('thumbnail')) {
                $upload = $this->cloudinary->uploadFile(
                    $request->file('thumbnail'),
                    [
                        'folder'        => $folder,
                        'resource_type' => 'image',
                    ]
                );

                $thumbUrl = $upload['secure_url'] ?? $upload['url'] ?? null;
            }

            $module = Module::create([
                'course_id'    => $validated['course_id'],
                'title'        => $validated['title'],
                'description'  => $validated['description'] ?? null,

                'video'        => $videoUrl,
                'thumbnail'    => $thumbUrl,
                'length'       => $length,
                'sort_order'   => $validated['sort_order'] ?? 0,
            ]);

            return ApiResponse::success($module, 'Module created successfully', 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * GET /api/modules/{id}
     */
    public function show(int $id)
    {
        $module = Module::find($id);

        if (! $module) {
            return ApiResponse::error('Module not found', 404);
        }

        return ApiResponse::success($module, 'Module fetched successfully');
    }

    /**
     * PUT /api/modules/{id}
     * multipart/form-data or JSON
     * - course_id (optional)
     * - title (optional)
     * - description (optional)
     * - video (optional)
     * - thumbnail (optional)
     * - sort_order (optional)
     */
    public function updateById(Request $request, int $id)
    {
        try {
            $module = Module::find($id);

            if (! $module) {
                return ApiResponse::error('Module not found', 404);
            }

            $validated = $request->validate([
                'course_id'    => 'nullable|integer|exists:courses,id',
                'title'        => 'nullable|string',
                'description'  => 'nullable|string',

                'video'        => 'nullable|file|mimetypes:video/mp4,video/quicktime,video/x-msvideo,video/x-matroska,video/webm|max:204800',
                'thumbnail'    => 'nullable|file|image|max:8192',
                'sort_order'   => 'nullable|integer',
            ]);

            // Determine which course folder to use:
            $courseIdToUse = $validated['course_id'] ?? $module->course_id;
            $course = Course::findOrFail($courseIdToUse);
            $folder = $this->moduleFolder($course);

            $data = [];

            foreach (['course_id', 'title', 'description', 'sort_order'] as $field) {
                if (array_key_exists($field, $validated) && $validated[$field] !== null) {
                    $data[$field] = $validated[$field];
                }
            }

            // Replace video
            if ($request->hasFile('video')) {
                $this->deleteIfExists($module->video);

                $upload = $this->cloudinary->uploadFile(
                    $request->file('video'),
                    [
                        'folder'        => $folder,
                        'resource_type' => 'video',
                    ]
                );

                $data['video']  = $upload['secure_url'] ?? $upload['url'] ?? null;
                $data['length'] = $upload['duration'] ?? $module->length;
            }

            // Replace thumbnail
            if ($request->hasFile('thumbnail')) {
                $this->deleteIfExists($module->thumbnail);

                $upload = $this->cloudinary->uploadFile(
                    $request->file('thumbnail'),
                    [
                        'folder'        => $folder,
                        'resource_type' => 'image',
                    ]
                );

                $data['thumbnail'] = $upload['secure_url'] ?? $upload['url'] ?? null;
            }

            if (! empty($data)) {
                $module->fill($data)->save();
            }

            return ApiResponse::success($module->fresh(), 'Module updated successfully');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * DELETE /api/modules/{id}
     */
    public function destroy(int $id)
    {
        try {
            $module = Module::find($id);

            if (! $module) {
                return ApiResponse::error('Module not found', 404);
            }

            // delete assets
            $this->deleteIfExists($module->video);
            $this->deleteIfExists($module->thumbnail);

            // clear relations
            $module->userModules()->delete();
            $module->learners()->detach();

            $module->delete();

            return ApiResponse::success(null, 'Module deleted successfully', 200);
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }
}
