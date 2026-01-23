<?php

namespace App\Http\Controllers\Api\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Services\CloudinaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
     * GET /api/modules
     * Optional: ?course_id=1 to filter by course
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
                // if you want it required:
                'course_id' => 'required|integer|exists:courses,id',

                // if you want to support "all modules" when course_id is 0 or missing:
                // 'course_id' => 'nullable|integer', 
            ]);

            $query = Module::query();

            if (!empty($validated['course_id']) && (int)$validated['course_id'] !== 0) {
                $query->where('course_id', (int)$validated['course_id']);
            }

            $modules = $query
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
     *
     * Body (multipart/form-data):
     *  - course_id: 1
     *  - video: [file] (<= 200 MB)
     *  - length: 120
     *  - sort_order: 1
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'course_id'  => 'required|integer|exists:courses,id',
                'video'      => 'nullable|file|mimetypes:video/mp4,video/quicktime,video/x-msvideo,video/x-matroska,video/webm|max:204800',
                'sort_order' => 'nullable|integer',
            ]);

            $course = Course::findOrFail($validated['course_id']);

            $videoUrl = null;
            $length   = null;

            if ($request->hasFile('video')) {
                $folder = 'courses/' . Str::slug($course->title); // → GEA/courses/slug

                $upload = $this->cloudinary->uploadFile(
                    $request->file('video'),
                    [
                        'folder'        => $folder,
                        'resource_type' => 'video',
                    ]
                );

                $videoUrl = $upload['secure_url'] ?? $upload['url'] ?? null;
                $length   = $upload['duration'] ?? null; // 👈 auto length
            }

            $module = Module::create([
                'course_id'  => $validated['course_id'],
                'video'      => $videoUrl,
                'length'     => $length,
                'sort_order' => $validated['sort_order'] ?? 0,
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
     *
     * Only non-null fields are updated.
     * Body (multipart/form-data or JSON if no video):
     *  - course_id? length? sort_order?
     *  - video? [file] (<= 200 MB) → replaces old video
     */
    public function updateById(Request $request, int $id)
    {
        try {
            $module = Module::find($id);
            $course = Course::findOrFail($module->course_id);

            if (! $module) {
                return ApiResponse::error('Module not found', 404);
            }

            $validated = $request->validate([
                'course_id'  => 'nullable|integer|exists:courses,id',
                'video'      => 'nullable|file|mimetypes:video/mp4,video/quicktime,video/x-msvideo,video/x-matroska,video/webm|max:204800',
                // 'length'     => 'nullable|numeric',
                'sort_order' => 'nullable|integer',
            ]);

            $data = [];

            foreach (['course_id',  'sort_order'] as $field) {
                if (array_key_exists($field, $validated) && $validated[$field] !== null) {
                    $data[$field] = $validated[$field];
                }
            }

            // handle video replacement
            if ($request->hasFile('video')) {
                if ($module->video) {
                    try {
                        $this->cloudinary->deleteByUrl($module->video);
                    } catch (\Throwable $e) {
                        // optional: log, but don't break update
                    }
                }
                $folder = 'courses/' . Str::slug($course->title);
                $upload = $this->cloudinary->uploadFile(
                    $request->file('video'),
                    [
                        'folder'        => $folder,
                        'resource_type' => 'video',
                    ]
                );

                $data['video'] = $upload['secure_url'] ?? $upload['url'] ?? null;
            }

            if (! empty($data)) {
                $module->fill($data);
                $module->save();
            }

            return ApiResponse::success($module, 'Module updated successfully');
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

            // delete video from Cloudinary if stored
            if ($module->video) {
                try {
                    $this->cloudinary->deleteByUrl($module->video);
                } catch (\Throwable $e) {
                    // optional: log
                }
            }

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
