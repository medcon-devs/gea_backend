<?php

namespace App\Http\Controllers\Api\Doctor\Courses;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Module;
use App\Models\UserModule;
use App\Models\UserCourse;
use App\Models\UserCompletedQuiz;
use App\Models\Quiz;
use App\Services\CertificateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CourseActionsController extends Controller
{
    /**
     * POST /api/doctor/courses/{course}/enroll
     */
    public function enroll(Request $request, int $courseId)
    {
        $user = Auth::user();

        // ✅ Make sure course exists AND has modules
        $course = Course::query()
            ->whereKey($courseId)
            ->whereHas('modules')
            ->first();

        if (! $course) {
            return ApiResponse::error('Course not found or has no modules', 404);
        }

        $userCourse = DB::transaction(function () use ($user, $courseId) {

            $existing = UserCourse::query()
                ->where('user_id', $user->id)
                ->where('course_id', $courseId)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing; // already enrolled
            }

            return UserCourse::create([
                'user_id'     => $user->id,
                'course_id'   => $courseId,
                'status'      => 1, // 1 = enrolled
                'enrolled_at' => now(),
            ]);
        });

        return ApiResponse::success([
            'course_id'   => $userCourse->course_id,
            'status'      => (int) $userCourse->status,
            'enrolled_at' => $userCourse->enrolled_at,
        ], $userCourse->wasRecentlyCreated ? 'Enrolled successfully' : 'Already enrolled', 201);
    }





    public function start(Request $request, int $courseId)
    {
        $user = Auth::user();

        $course = Course::query()
            ->whereKey($courseId)
            ->whereHas('modules')
            ->first();

        if (! $course) {
            return ApiResponse::error('Course not found or has no modules', 404);
        }

        $result = DB::transaction(function () use ($user, $courseId, $course) {

            // 1) Ensure enrollment exists
            $userCourse = UserCourse::query()
                ->where('user_id', $user->id)
                ->where('course_id', $courseId)
                ->lockForUpdate()
                ->first();

            if (! $userCourse) {
                $userCourse = UserCourse::create([
                    'user_id'     => $user->id,
                    'course_id'   => $courseId,
                    'status'      => 1,     // 1 = enrolled
                    'enrolled_at' => now(),
                ]);
            }

            // 2) Find first module by sort_order (fallback id)
            $firstModule = Module::query()
                ->where('course_id', $courseId)
                ->orderByRaw('COALESCE(sort_order, 999999) asc')
                ->orderBy('id', 'asc')
                ->first();

            if (! $firstModule) {
                // should not happen due to whereHas('modules'), but safe
                throw new \RuntimeException('Course has no modules');
            }

            // 3) Create/ensure user_modules row for the first module
            $userModule = UserModule::query()
                ->where('user_id', $user->id)
                ->where('module_id', $firstModule->id)
                ->lockForUpdate()
                ->first();

            if (! $userModule) {
                $userModule = UserModule::create([
                    'user_id'   => $user->id,
                    'module_id' => $firstModule->id,
                    'status'    => 1, // 1 = started
                ]);
            } else {
                // If it exists but was completed, keep it completed (or force started if you want)
                if ((int) $userModule->status !== 2) {
                    $userModule->update(['status' => 1]);
                }
            }

            // 4) Update user_courses to started (2)
            if ((int) $userCourse->status < 2) {
                $updates = ['status' => 2];

                // only set started_at if the column exists in your table
                if (array_key_exists('started_at', $userCourse->getAttributes()) && ! $userCourse->started_at) {
                    $updates['started_at'] = now();
                }

                $userCourse->update($updates);
            }

            return [
                'course_id' => $courseId,
                'course_status' => (int) $userCourse->fresh()->status, // 1/2/3
                'first_module' => [
                    'id' => $firstModule->id,
                    'sort_order' => $firstModule->sort_order,
                ],
                'user_module_status' => (int) $userModule->status, // 1 started / 2 completed
            ];
        });

        return ApiResponse::success($result, 'Course started successfully', 200);
    }




    public function completeModule(int $courseId)
    {
        $user = Auth::user();

        return DB::transaction(function () use ($user, $courseId) {

            // 1️⃣ Must be enrolled
            $userCourse = UserCourse::where('user_id', $user->id)
                ->where('course_id', $courseId)
                ->lockForUpdate()
                ->first();

            if (! $userCourse) {
                return ApiResponse::error('Not enrolled in this course', 403);
            }

            // 2️⃣ Course must be started
            if ((int) $userCourse->status < 2) {
                return ApiResponse::error('Course not started', 422);
            }

            // 3️⃣ Get current started module
            $currentUserModule = UserModule::where('user_id', $user->id)
                ->whereHas('module', function ($q) use ($courseId) {
                    $q->where('course_id', $courseId);
                })
                ->where('status', 1) // started
                ->with('module:id,course_id,sort_order')
                ->lockForUpdate()
                ->first();

            if (! $currentUserModule) {
                return ApiResponse::error('No active module found', 422);
            }

            // 4️⃣ Complete current module
            $currentUserModule->update(['status' => 2]);

            $currentModule = $currentUserModule->module;

            // 5️⃣ Get next module by sort_order
            $nextModule = \App\Models\Module::where('course_id', $courseId)
                ->where('sort_order', '>', $currentModule->sort_order)
                ->orderBy('sort_order')
                ->first();

            if ($nextModule) {

                UserModule::firstOrCreate(
                    [
                        'user_id'   => $user->id,
                        'module_id' => $nextModule->id,
                    ],
                    [
                        'status' => 1 // started
                    ]
                );

                return ApiResponse::success([
                    'course_status' => (int) $userCourse->status,
                    'completed_module_id' => $currentModule->id,
                    'next_module_id' => $nextModule->id,
                ], 'Module completed');
            }

            // 6️⃣ No next module → complete course
            $userCourse->update([
                'status' => 3,
                'completed_at' => now(),
            ]);

            return ApiResponse::success([
                'course_status' => 3,
                'completed_module_id' => $currentModule->id,
                'next_module_id' => null,
            ], 'Course completed successfully');
        });
    }


    public function submitQuizAndGetCertificate(Request $request, int $courseId)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'user_score' => 'required|string|max:50',

            // answers per quiz
            'answers' => 'required|array|min:1',
            'answers.*.quiz_id'   => 'required|integer|exists:quizes,id',
            'answers.*.answers'   => 'required|array|min:1',
            'answers.*.answers.*' => 'required|string|max:500',
        ]);

        $course = Course::find($courseId);
        if (! $course) {
            return ApiResponse::error('Course not found', 404);
        }

        $userCourse = UserCourse::where('user_id', $user->id)
            ->where('course_id', $courseId)
            ->first();

        if (! $userCourse) {
            return ApiResponse::error('You are not enrolled in this course', 403);
        }

        // ✅ course must be completed already
        if ((int) $userCourse->status !== 3) {
            return ApiResponse::error('Course is not completed yet', 422);
        }

        // ✅ make sure submitted quizzes belong to this course
        $courseQuizIds = Quiz::where('course_id', $courseId)->pluck('id')->all();
        $submittedQuizIds = collect($validated['answers'])->pluck('quiz_id')->all();

        foreach ($submittedQuizIds as $qid) {
            if (! in_array($qid, $courseQuizIds, true)) {
                return ApiResponse::error("Quiz {$qid} does not belong to this course", 422);
            }
        }

        DB::transaction(function () use ($user, $userCourse, $validated) {

            // 1) save answers per quiz
            foreach ($validated['answers'] as $row) {
                UserCompletedQuiz::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'quiz_id' => (int) $row['quiz_id'],
                    ],
                    [
                        'answers' => $row['answers'], // array<string>
                    ]
                );
            }

            // 2) save score only (do NOT change course status)
            $userCourse->update([
                'user_score' => $validated['user_score'],
            ]);
        });

        // ✅ If certificate already exists, return it (no regenerate)
        if ($userCourse->certificate_url) {
            return ApiResponse::success([
                'certificate_url' => $userCourse->certificate_url,
                'certificate_thumbnail' => $course->certificate_thumbnail,
                'user_score'      => $userCourse->user_score,
            ], 'Answers saved successfully');
        }

        // 3) reuse existing certificate generation method (no rewrite)
        $certificateController = app(CertificateController::class);
        $certificateService    = app(CertificateService::class);

        // generateAndSend expects user_score in request
        $request->merge(['user_score' => $validated['user_score']]);

        return $certificateController->generateAndSend(
            $request,
            $userCourse->fresh(),
            $certificateService
        );
    }



    public function toggleBookmark(int $courseId)
    {
        $user = Auth::user();

        // optional: only allow bookmarking courses that have modules
        $courseExists = Course::query()
            ->whereKey($courseId)
            ->whereHas('modules')
            ->exists();

        if (! $courseExists) {
            return ApiResponse::error('Course not found or has no modules', 404);
        }

        $userCourse = DB::transaction(function () use ($user, $courseId) {

            $userCourse = UserCourse::query()
                ->where('user_id', $user->id)
                ->where('course_id', $courseId)
                ->lockForUpdate()
                ->first();

            // If not enrolled, create row so we can store bookmark
            if (! $userCourse) {
                $userCourse = UserCourse::create([
                    'user_id'      => $user->id,
                    'course_id'    => $courseId,
                    'status'       => 1,      // enrolled
                    'enrolled_at'  => now(),
                    'bookmarked_at' => now(),  // bookmarked now
                ]);

                return $userCourse;
            }

            // Toggle bookmark
            $newValue = $userCourse->bookmarked_at ? null : now();
            $userCourse->update(['bookmarked_at' => $newValue]);

            return $userCourse->fresh();
        });

        return ApiResponse::success([
            'course_id'      => $courseId,
            'is_bookmarked'  => (bool) $userCourse->bookmarked_at,
            'bookmarked_at'  => $userCourse->bookmarked_at,
        ], 'Bookmark updated successfully');
    }
}
