<?php

namespace App\Http\Controllers\Api\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\CloudinaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CourseController extends Controller
{
    protected CloudinaryService $cloudinary;

    public function __construct(CloudinaryService $cloudinary)
    {
        $this->cloudinary = $cloudinary;
    }

    /**
     * GET /api/courses
     */
    public function index()
    {
        $courses = Course::with([
            // 'lectures',
            // 'benefits',
            // 'faculties',
            'categories',
        ])->orderBy('id', 'desc')->get();

        return ApiResponse::success($courses, 'Courses fetched successfully');
    }

    /**
     * POST /api/courses
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'title'           => 'required|string|max:255',
                'accredite'       => 'nullable|string|max:255',
                'cme_point'       => 'nullable|numeric',
                'interoduction'   => 'nullable|string',
                'target_audience' => 'nullable|string',
                'image'           => 'nullable|file|image|max:8192',
            ]);

            $imageUrl = null;

            if ($request->hasFile('image')) {
                $upload = $this->cloudinary->uploadFile(
                    $request->file('image'),
                    ['folder' => 'courses']
                );

                $imageUrl = $upload['secure_url'] ?? $upload['url'] ?? null;
            }

            $course = Course::create([
                'title'           => $validated['title'],
                'accredite'       => $validated['accredite']       ?? null,
                'cme_point'       => $validated['cme_point']       ?? null,
                'interoduction'   => $validated['interoduction']   ?? null,
                'target_audience' => $validated['target_audience'] ?? null,
                'image'           => $imageUrl,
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
        'quizes'
    ])->find($id);

    if (! $course) {
        return ApiResponse::error('Course not found', 404);
    }

    // total length in seconds from modules
    $totalSeconds = (int) $course->modules->sum('length');

    // convert to human readable string, e.g. "1 hour 5 minutes"
    $totalLenghtHuman = $this->formatDuration($totalSeconds);

    // turn model into array and append the extra field
    $data = $course->toArray();
    $data['total_lenght'] = $totalLenghtHuman;   // ✅ appears alongside cme_point in response
    $data['total_lenght_seconds'] = $totalSeconds; // optional, nice for frontend

    return ApiResponse::success($data, 'Course fetched successfully');
}


    public function updateCourse(Request $request, int $id)
    {
        try {
            $course = Course::find($id);

            if (! $course) {
                return ApiResponse::error('Course not found', 404);
            }

            $validated = $request->validate([
                'title'           => 'nullable|string|max:255',
                'accredite'       => 'nullable|string|max:255',
                'cme_point'       => 'nullable|numeric',
                'interoduction'   => 'nullable|string',
                'target_audience' => 'nullable|string',
                'image'           => 'nullable|file|image|max:8192',
            ]);

            $data = [];

            // update only non-null simple fields
            foreach (['title', 'accredite', 'cme_point', 'interoduction', 'target_audience'] as $field) {
                if (array_key_exists($field, $validated) && $validated[$field] !== null) {
                    $data[$field] = $validated[$field];
                }
            }

            // image: only if a new file is sent
            if ($request->hasFile('image')) {
                if ($course->image) {
                    try {
                        $this->cloudinary->deleteByUrl($course->image);
                    } catch (\Throwable $e) {
                        // optional: log, but don't fail
                    }
                }

                $upload = $this->cloudinary->uploadFile(
                    $request->file('image'),
                    ['folder' => 'courses']
                );

                $data['image'] = $upload['secure_url'] ?? $upload['url'] ?? null;
            }

            if (! empty($data)) {
                $course->fill($data);
                $course->save();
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

            // optional: delete image from Cloudinary
            if ($course->image) {
                try {
                    $this->cloudinary->deleteByUrl($course->image);
                } catch (\Throwable $e) {
                    // optional: log
                }
            }

            // detach relations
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
                'faculties'              => 'nullable|array',
                'faculties.*.id'         => 'required_with:faculties|integer|exists:faculties,id',
                'faculties.*.sort_order' => 'nullable|integer',

                'categories'              => 'nullable|array',
                'categories.*.id'         => 'required_with:categories|integer|exists:categories,id',
                'categories.*.sort_order' => 'nullable|integer',


                'benefits'             => 'nullable|array',
                'benefits.*.text'      => 'required_with:benefits|string',
                'benefits.*.sort_order' => 'nullable|integer',

                'lectures'             => 'nullable|array',
                'lectures.*.text'      => 'required_with:lectures|string',
                'lectures.*.sort_order' => 'nullable|integer',
            ]);

            $course = DB::transaction(function () use ($course, $validated) {

                // 1) Faculties & categories
                if (array_key_exists('faculties', $validated)) {
                    $facultyPivot = collect($validated['faculties'] ?? [])->mapWithKeys(
                        fn ($f, $idx) => [
                            $f['id'] => [
                                'sort_order' => $f['sort_order'] ?? ($idx + 1),
                            ],
                        ]
                    )->all();
                
                    $course->faculties()->sync($facultyPivot);
                }
                
                if (array_key_exists('categories', $validated)) {
                    $categoryPivot = collect($validated['categories'] ?? [])->mapWithKeys(
                        fn ($c, $idx) => [
                            $c['id'] => [
                                'sort_order' => $c['sort_order'] ?? ($idx + 1),
                            ],
                        ]
                    )->all();
                
                    $course->categories()->sync($categoryPivot);
                }

                // 2) Benefits (replace if provided)
                if (array_key_exists('benefits', $validated)) {
                    $course->benefits()->delete();

                    if (!empty($validated['benefits'])) {
                        $benefitsData = collect($validated['benefits'])->map(
                            fn($b, $idx) => [
                                'text'       => $b['text'],
                                'sort_order' => $b['sort_order'] ?? ($idx + 1),
                            ]
                        )->all();

                        $course->benefits()->createMany($benefitsData);
                    }
                }

                // 3) Lectures (replace if provided) – using your Lecture model
                if (array_key_exists('lectures', $validated)) {
                    $course->lectures()->delete();

                    if (!empty($validated['lectures'])) {
                        $lecturesData = collect($validated['lectures'])->map(
                            fn($l, $idx) => [
                                'text'       => $l['text'],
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
                'faculties'              => 'nullable|array',
                'faculties.*.id'         => 'required_with:faculties|integer|exists:faculties,id',
                'faculties.*.sort_order' => 'nullable|integer',

                'categories'              => 'nullable|array',
                'categories.*.id'         => 'required_with:categories|integer|exists:categories,id',
                'categories.*.sort_order' => 'nullable|integer',


                'benefits'               => 'nullable|array',
                'benefits.*.text'        => 'required_with:benefits|string',
                'benefits.*.sort_order'  => 'nullable|integer',

                'lectures'               => 'nullable|array',
                'lectures.*.text'        => 'required_with:lectures|string',
                'lectures.*.sort_order'  => 'nullable|integer',
            ]);

            $course = DB::transaction(function () use ($course, $validated) {
                // 1) faculties & categories (sync if keys exist)
                if (array_key_exists('faculties', $validated)) {
                    $facultyPivot = collect($validated['faculties'] ?? [])->mapWithKeys(
                        fn ($f, $idx) => [
                            $f['id'] => [
                                'sort_order' => $f['sort_order'] ?? ($idx + 1),
                            ],
                        ]
                    )->all();
                
                    $course->faculties()->sync($facultyPivot);
                }
                
                if (array_key_exists('categories', $validated)) {
                    $categoryPivot = collect($validated['categories'] ?? [])->mapWithKeys(
                        fn ($c, $idx) => [
                            $c['id'] => [
                                'sort_order' => $c['sort_order'] ?? ($idx + 1),
                            ],
                        ]
                    )->all();
                
                    $course->categories()->sync($categoryPivot);
                }
                

                // 2) benefits – full replace if key exists
                if (array_key_exists('benefits', $validated)) {
                    $course->benefits()->delete();

                    if (! empty($validated['benefits'])) {
                        $benefitsData = collect($validated['benefits'])->map(
                            fn($b, $idx) => [
                                'text'       => $b['text'],
                                'sort_order' => $b['sort_order'] ?? ($idx + 1),
                            ]
                        )->all();

                        $course->benefits()->createMany($benefitsData);
                    }
                }

                // 3) lectures – full replace if key exists
                if (array_key_exists('lectures', $validated)) {
                    $course->lectures()->delete();

                    if (! empty($validated['lectures'])) {
                        $lecturesData = collect($validated['lectures'])->map(
                            fn($l, $idx) => [
                                'text'       => $l['text'],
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



    protected function formatDuration(int $seconds): string
{
    if ($seconds <= 0) {
        return '0 min';
    }

    $hours   = intdiv($seconds, 3600);
    $minutes = intdiv($seconds % 3600, 60);
    $secs    = $seconds % 60;

    $parts = [];

    if ($hours > 0) {
        $parts[] = $hours . ' ' . ($hours === 1 ? 'hour' : 'hours');
    }

    if ($minutes > 0) {
        $parts[] = $minutes . ' ' . ($minutes === 1 ? 'minute' : 'minutes');
    }

    // only show seconds if there are no hours and minutes are small,
    // or you want full precision:
    if ($secs > 0 && $hours === 0) {
        $parts[] = $secs . ' ' . ($secs === 1 ? 'second' : 'seconds');
    }

    return implode(' ', $parts);
}
}
