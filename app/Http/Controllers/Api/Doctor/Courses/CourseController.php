<?php

namespace App\Http\Controllers\Api\Doctor\Courses;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\UserModule;
use App\Services\CloudinaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class CourseController extends Controller
{
    protected CloudinaryService $cloudinary;

    public function __construct(CloudinaryService $cloudinary)
    {
        $this->cloudinary = $cloudinary;
    }

    /**
     * Cloudinary folder: GEA/Courses/{course_name}/
     * (CloudinaryService prefixes base folder "GEA" automatically)
     */
    protected function courseFolder(string $title): string
    {
        return 'Courses/' . Str::slug($title);
    }

    protected function deleteIfExists(?string $url): void
    {
        if (! $url) return;

        try {
            $this->cloudinary->deleteByUrl($url);
        } catch (\Throwable $e) {
            // optional: log
        }
    }

    protected function upload(Request $request, string $field, string $folder, string $resourceType = 'image'): ?string
    {
        if (! $request->hasFile($field)) return null;

        $upload = $this->cloudinary->uploadFile(
            $request->file($field),
            [
                'folder' => $folder,
                'resource_type' => $resourceType, // image | raw
            ]
        );

        return $upload['secure_url'] ?? $upload['url'] ?? null;
    }

    /**
     * GET /api/courses
     */
    public function index()
    {
        $courses = Course::with(['categories'])
            ->orderBy('id', 'desc')
            ->get();

        return ApiResponse::success($courses, 'Courses fetched successfully');
    }

    /**
     * POST /api/courses
     * ✅ create course WITHOUT certificate files
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'title'             => 'required|string|max:255',
                'accredite'         => 'nullable|string|max:255',
                'cme_point'         => 'nullable|numeric',
                'interoduction'     => 'nullable|string',
                'target_audience'   => 'nullable|string',

                // ✅ thumbnails only
                'small_thumbnail'   => 'nullable|file|image|max:8192',
                'big_thumbnail'     => 'nullable|file|image|max:8192',
            ]);

            $folder = $this->courseFolder($validated['title']);

            $course = Course::create([
                'title'            => $validated['title'],
                'accredite'        => $validated['accredite']       ?? null,
                'cme_point'        => $validated['cme_point']       ?? null,
                'interoduction'    => $validated['interoduction']   ?? null,
                'target_audience'  => $validated['target_audience'] ?? null,

                'small_thumbnail'  => $this->upload($request, 'small_thumbnail', $folder, 'image'),
                'big_thumbnail'    => $this->upload($request, 'big_thumbnail', $folder, 'image'),
            ]);

            $course->load([
                'modules',
                'lectures',
                'benefits',
                'faculties',
                'categories',
                'quizes',
                'enrollments',
            ]);

            return ApiResponse::success($course, 'Course created successfully', 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * GET /api/courses/{id}
     */
    public function show(int $id)
    {
        $course = Course::with([
            'lectures',
            'benefits',
            'faculties',
            'categories',
            'modules',
            'quizes',
        ])->find($id);

        if (! $course) {
            return ApiResponse::error('Course not found', 404);
        }

        $totalSeconds = (int) $course->modules->sum('length');
        $totalLenghtHuman = $this->formatDuration($totalSeconds);

        $data = $course->toArray();
        $data['total_lenght'] = $totalLenghtHuman;
        $data['total_lenght_seconds'] = $totalSeconds;

        return ApiResponse::success($data, 'Course fetched successfully');
    }

    /**
     * PUT/PATCH /api/courses/{id}
     * ✅ update course WITHOUT certificate files
     */
    public function updateCourse(Request $request, int $id)
    {
        try {
            $course = Course::find($id);

            if (! $course) {
                return ApiResponse::error('Course not found', 404);
            }

            $validated = $request->validate([
                'title'             => 'nullable|string|max:255',
                'accredite'         => 'nullable|string|max:255',
                'cme_point'         => 'nullable|numeric',
                'interoduction'     => 'nullable|string',
                'target_audience'   => 'nullable|string',

                // ✅ thumbnails only
                'small_thumbnail'   => 'nullable|file|image|max:8192',
                'big_thumbnail'     => 'nullable|file|image|max:8192',
            ]);

            $data = [];

            foreach (['title', 'accredite', 'cme_point', 'interoduction', 'target_audience'] as $field) {
                if (array_key_exists($field, $validated) && $validated[$field] !== null) {
                    $data[$field] = $validated[$field];
                }
            }

            $effectiveTitle = $data['title'] ?? $course->title;
            $folder = $this->courseFolder($effectiveTitle);

            if ($request->hasFile('small_thumbnail')) {
                $this->deleteIfExists($course->small_thumbnail);
                $data['small_thumbnail'] = $this->upload($request, 'small_thumbnail', $folder, 'image');
            }

            if ($request->hasFile('big_thumbnail')) {
                $this->deleteIfExists($course->big_thumbnail);
                $data['big_thumbnail'] = $this->upload($request, 'big_thumbnail', $folder, 'image');
            }

            if (! empty($data)) {
                $course->fill($data)->save();
            }

            $course->load([
                'modules',
                'lectures',
                'benefits',
                'faculties',
                'categories',
                'quizes',
                'enrollments',
            ]);

            return ApiResponse::success($course, 'Course updated successfully');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * DELETE /api/courses/{id}
     */
    public function destroy(int $id)
    {
        try {
            $course = Course::find($id);

            if (! $course) {
                return ApiResponse::error('Course not found', 404);
            }

            // ✅ delete thumbnails
            foreach (['small_thumbnail', 'big_thumbnail'] as $field) {
                $this->deleteIfExists($course->{$field});
            }

            // ✅ also delete certificate assets if exist (safe)
            foreach (['certificate', 'certificate_thumbnail'] as $field) {
                $this->deleteIfExists($course->{$field});
            }

            $course->faculties()->detach();
            $course->categories()->detach();

            $course->delete();

            return ApiResponse::success(null, 'Course deleted successfully', 200);
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    public function storeDetails(Request $request, Course $course)
    {
        try {
            $validated = $request->validate([
                'faculties'               => 'nullable|array',
                'faculties.*.id'          => 'required_with:faculties|integer|exists:faculties,id',
                'faculties.*.sort_order'  => 'nullable|integer',

                'categories'              => 'nullable|array',
                'categories.*.id'         => 'required_with:categories|integer|exists:categories,id',
                'categories.*.sort_order' => 'nullable|integer',

                'benefits'                => 'nullable|array',
                'benefits.*.text'         => 'required_with:benefits|string',
                'benefits.*.sort_order'   => 'nullable|integer',

                'lectures'                => 'nullable|array',
                'lectures.*.text'         => 'required_with:lectures|string',
                'lectures.*.sort_order'   => 'nullable|integer',
            ]);

            $course = DB::transaction(function () use ($course, $validated) {

                if (array_key_exists('faculties', $validated)) {
                    $facultyPivot = collect($validated['faculties'] ?? [])->mapWithKeys(
                        fn($f, $idx) => [
                            $f['id'] => ['sort_order' => $f['sort_order'] ?? ($idx + 1)],
                        ]
                    )->all();

                    $course->faculties()->sync($facultyPivot);
                }

                if (array_key_exists('categories', $validated)) {
                    $categoryPivot = collect($validated['categories'] ?? [])->mapWithKeys(
                        fn($c, $idx) => [
                            $c['id'] => ['sort_order' => $c['sort_order'] ?? ($idx + 1)],
                        ]
                    )->all();

                    $course->categories()->sync($categoryPivot);
                }

                if (array_key_exists('benefits', $validated)) {
                    $course->benefits()->delete();

                    if (! empty($validated['benefits'])) {
                        $benefitsData = collect($validated['benefits'])->map(
                            fn($b, $idx) => [
                                'text' => $b['text'],
                                'sort_order' => $b['sort_order'] ?? ($idx + 1),
                            ]
                        )->all();

                        $course->benefits()->createMany($benefitsData);
                    }
                }

                if (array_key_exists('lectures', $validated)) {
                    $course->lectures()->delete();

                    if (! empty($validated['lectures'])) {
                        $lecturesData = collect($validated['lectures'])->map(
                            fn($l, $idx) => [
                                'text' => $l['text'],
                                'sort_order' => $l['sort_order'] ?? ($idx + 1),
                            ]
                        )->all();

                        $course->lectures()->createMany($lecturesData);
                    }
                }

                return $course;
            });

            $course->load([
                'modules',
                'lectures',
                'benefits',
                'faculties',
                'categories',
                'quizes',
                'enrollments',
            ]);

            return ApiResponse::success($course, 'Course details saved successfully');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    public function updateCourseDetails(Request $request, int $id)
    {
        try {
            $course = Course::find($id);

            if (! $course) {
                return ApiResponse::error('Course not found', 404);
            }

            $validated = $request->validate([
                'faculties'               => 'nullable|array',
                'faculties.*.id'          => 'required_with:faculties|integer|exists:faculties,id',
                'faculties.*.sort_order'  => 'nullable|integer',

                'categories'              => 'nullable|array',
                'categories.*.id'         => 'required_with:categories|integer|exists:categories,id',
                'categories.*.sort_order' => 'nullable|integer',

                'benefits'                => 'nullable|array',
                'benefits.*.text'         => 'required_with:benefits|string',
                'benefits.*.sort_order'   => 'nullable|integer',

                'lectures'                => 'nullable|array',
                'lectures.*.text'         => 'required_with:lectures|string',
                'lectures.*.sort_order'   => 'nullable|integer',
            ]);

            $course = DB::transaction(function () use ($course, $validated) {

                if (array_key_exists('faculties', $validated)) {
                    $facultyPivot = collect($validated['faculties'] ?? [])->mapWithKeys(
                        fn($f, $idx) => [
                            $f['id'] => ['sort_order' => $f['sort_order'] ?? ($idx + 1)],
                        ]
                    )->all();

                    $course->faculties()->sync($facultyPivot);
                }

                if (array_key_exists('categories', $validated)) {
                    $categoryPivot = collect($validated['categories'] ?? [])->mapWithKeys(
                        fn($c, $idx) => [
                            $c['id'] => ['sort_order' => $c['sort_order'] ?? ($idx + 1)],
                        ]
                    )->all();

                    $course->categories()->sync($categoryPivot);
                }

                if (array_key_exists('benefits', $validated)) {
                    $course->benefits()->delete();

                    if (! empty($validated['benefits'])) {
                        $benefitsData = collect($validated['benefits'])->map(
                            fn($b, $idx) => [
                                'text' => $b['text'],
                                'sort_order' => $b['sort_order'] ?? ($idx + 1),
                            ]
                        )->all();

                        $course->benefits()->createMany($benefitsData);
                    }
                }

                if (array_key_exists('lectures', $validated)) {
                    $course->lectures()->delete();

                    if (! empty($validated['lectures'])) {
                        $lecturesData = collect($validated['lectures'])->map(
                            fn($l, $idx) => [
                                'text' => $l['text'],
                                'sort_order' => $l['sort_order'] ?? ($idx + 1),
                            ]
                        )->all();

                        $course->lectures()->createMany($lecturesData);
                    }
                }

                return $course;
            });

            $course->load([
                'modules',
                'lectures',
                'benefits',
                'faculties',
                'categories',
                'quizes',
                'enrollments',
            ]);

            return ApiResponse::success($course, 'Course details updated successfully');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }


    public function allCourses(Request $request)
    {
        $user = Auth::user();

        $perPage = (int) $request->get('per_page', 15);
        $perPage = max(1, min($perPage, 50));

        $paginator = Course::query()
            ->select(['id', 'title', 'accredite', 'small_thumbnail'])->has('modules')
            ->with([
                'categories:id,text',
                'userCourses' => function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                        ->select(['id', 'user_id', 'course_id', 'status']);
                },
            ])
            ->orderByDesc('id')
            ->paginate($perPage);

        $items = $paginator->getCollection()->map(function (\App\Models\Course $course) {
            $uc = $course->userCourses->first(); // may be null

            $apiStatus = $uc ? (int) $uc->status : 0;

            return [
                'id'              => $course->id,
                'title'           => $course->title,
                'accredite'       => $course->accredite,
                'thumbnail'       => $course->small_thumbnail,
                'status'          => $apiStatus,

                'categories'      => $course->categories->pluck('text')->values()->all(),
            ];
        });

        $paginator->setCollection($items);

        return ApiResponse::success($paginator, 'Courses fetched successfully');
    }

    public function showDetails(int $id)
    {
        $user = Auth::user();

        $course = Course::with([
            'lectures',
            'benefits',
            'faculties',
            'categories',
            'modules' => function ($q) {
                $q->orderBy('sort_order')->orderBy('id');
            },
            'userCourses' => function ($q) use ($user) {
                $q->where('user_id', $user->id);
            },
        ])->find($id);

        if (! $course) {
            return ApiResponse::error('Course not found', 404);
        }

        $userCourse = $course->userCourses->first();

        // Load user module statuses
        $userModules = [];
        if ($userCourse) {
            $userModules = UserModule::where('user_id', $user->id)
                ->whereIn('module_id', $course->modules->pluck('id'))
                ->get()
                ->keyBy('module_id');
        }

        // Format modules with user status
        $modules = $course->modules->map(function ($module) use ($userModules) {

            $userModule = $userModules[$module->id] ?? null;

            return [
                'id'        => $module->id,
                'video'     => $module->video,
                'title'     => $module->title,
                'description' => $module->description,
                'thumbnail' => $module->thumbnail,
                'length'    => $module->length,
                'sort_order' => $module->sort_order,
                'status'    => $userModule ? (int) $userModule->status : 0, // 0 = not started
            ];
        });

        // Calculate total duration
        $totalSeconds = (int) $course->modules->sum('length');
        $totalLengthHuman = $this->formatDuration($totalSeconds);

        $data = [
            'id'          => $course->id,
            'title'       => $course->title,
            'accredite'   => $course->accredite,
            'cme_point'  => $course->cme_point,
            'small_thumbnail' => $course->small_thumbnail,
            'big_thumbnail'   => $course->big_thumbnail,
            'interoduction'   => $course->interoduction,
            'target_audience' => $course->target_audience,

            'categories'  => $course->categories->pluck('text')->values(),
            'benefits'    => $course->benefits,
            'lectures'    => $course->lectures,
            'faculties'   => $course->faculties,

            'modules'     => $modules,

            'total_length'          => "1 Hour",
            // 'total_length'          => $totalLengthHuman,
            
            'total_length_seconds'  => $totalSeconds,

            // 👇 user course extra data
            'user_course' => $userCourse ? [
                'status'          => (int) $userCourse->status,
                'user_score'      => $userCourse->user_score,
                'certificate_url' => $userCourse->certificate_url,
                'bookmarked_at'   => $userCourse->bookmarked_at,
                'enrolled_at'     => $userCourse->enrolled_at,
                'started_at'      => $userCourse->started_at,
                'completed_at'    => $userCourse->completed_at,
                'certificate_thumbnail' => $course->certificate_thumbnail
            ] : null,
        ];

        return ApiResponse::success($data, 'Course details fetched successfully');
    }

    public function enrolledCourses(Request $request)
    {
        $user = Auth::user();

        $perPage = (int) $request->get('per_page', 15);
        $perPage = max(1, min($perPage, 50));

        $paginator = Course::query()
            ->select(['id', 'title', 'accredite', 'small_thumbnail'])
            ->has('modules') // ✅ only courses with modules
            ->whereHas('userCourses', function ($q) use ($user) {
                $q->where('user_id', $user->id)->where('status', 1);
            }) // ✅ only enrolled
            ->with([
                'categories:id,text',
                'userCourses' => function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                        ->select(['id', 'user_id', 'course_id', 'status']);
                },
            ])
            ->orderByDesc('id')
            ->paginate($perPage);

        $items = $paginator->getCollection()->map(function (Course $course) {
            $uc = $course->userCourses->first(); // ✅ guaranteed exists due to whereHas()

            return [
                'id'         => $course->id,
                'title'      => $course->title,
                'accredite'  => $course->accredite,
                'thumbnail'  => $course->small_thumbnail,
                'status'     => (int) $uc->status, // 1/2/3
                'categories' => $course->categories->pluck('text')->values()->all(),
            ];
        });

        $paginator->setCollection($items);

        return ApiResponse::success($paginator, 'Enrolled courses fetched successfully');
    }

    public function completedCourses(Request $request)
    {
        $user = Auth::user();

        $perPage = (int) $request->get('per_page', 15);
        $perPage = max(1, min($perPage, 50));

        $paginator = Course::query()
            ->select(['id', 'title', 'accredite', 'small_thumbnail'])
            ->has('modules') // ✅ only courses with modules
            ->whereHas('userCourses', function ($q) use ($user) {
                $q->where('user_id', $user->id)->where('status', 3);
            }) // ✅ only enrolled
            ->with([
                'categories:id,text',
                'userCourses' => function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                        ->select(['id', 'user_id', 'course_id', 'status']);
                },
            ])
            ->orderByDesc('id')
            ->paginate($perPage);

        $items = $paginator->getCollection()->map(function (Course $course) {
            $uc = $course->userCourses->first(); // ✅ guaranteed exists due to whereHas()

            return [
                'id'         => $course->id,
                'title'      => $course->title,
                'accredite'  => $course->accredite,
                'thumbnail'  => $course->small_thumbnail,
                'status'     => (int) $uc->status, // 1/2/3
                'categories' => $course->categories->pluck('text')->values()->all(),
            ];
        });

        $paginator->setCollection($items);

        return ApiResponse::success($paginator, 'Enrolled courses fetched successfully');
    }
    

    public function bookmarkedCourses(Request $request)
    {
        $user = Auth::user();

        $perPage = (int) $request->get('per_page', 15);
        $perPage = max(1, min($perPage, 50));

        $paginator = Course::query()
            ->select(['id', 'title', 'accredite', 'small_thumbnail'])
            ->has('modules')
            ->whereHas('userCourses', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->whereNotNull('bookmarked_at'); // ✅ only bookmarked
            })
            ->with([
                'categories:id,text',
                'userCourses' => function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                        ->whereNotNull('bookmarked_at')
                        ->select(['id', 'user_id', 'course_id', 'status', 'bookmarked_at']);
                },
            ])
            ->orderByDesc('id')
            ->paginate($perPage);

        $items = $paginator->getCollection()->map(function (Course $course) {
            $uc = $course->userCourses->first(); // guaranteed exists

            return [
                'id'         => $course->id,
                'title'      => $course->title,
                'accredite'  => $course->accredite,
                'thumbnail'  => $course->small_thumbnail,
                'status'     => (int) $uc->status,
                'categories' => $course->categories->pluck('text')->values()->all(),
            ];
        });

        $paginator->setCollection($items);

        return ApiResponse::success($paginator, 'Bookmarked courses fetched successfully');
    }


    protected function formatDuration(int $seconds): string
    {
        if ($seconds <= 0) return '0 min';

        $hours   = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs    = $seconds % 60;

        $parts = [];

        if ($hours > 0)   $parts[] = $hours . ' ' . ($hours === 1 ? 'hour' : 'hours');
        if ($minutes > 0) $parts[] = $minutes . ' ' . ($minutes === 1 ? 'minute' : 'minutes');
        if ($secs > 0 && $hours === 0) $parts[] = $secs . ' ' . ($secs === 1 ? 'second' : 'seconds');

        return implode(' ', $parts);
    }
}
