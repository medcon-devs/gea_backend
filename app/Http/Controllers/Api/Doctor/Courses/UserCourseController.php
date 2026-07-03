<?php

namespace App\Http\Controllers\Api\Doctor\Courses;

use App\Http\Controllers\Controller;
use App\Models\UserCourse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Helpers\ApiResponse;

class UserCourseController extends Controller
{
    /**
     * Enroll user in course
     */
    public function store(Request $request)
    {
        $request->validate([
            'course_id' => 'required|exists:courses,id',
        ]);

        $user = Auth::user();

        $userCourse = UserCourse::firstOrCreate(
            [
                'user_id'   => $user->id,
                'course_id' => $request->course_id,
            ],
            [
                'status'      => 0, // enrolled
                'enrolled_at' => now(),
            ]
        );

        return response()->json([
            'message' => 'User enrolled successfully',
            'data' => $userCourse
        ], 201);
    }

    /**
     * Update user course progress
     */
    public function update(Request $request, UserCourse $userCourse)
    {
        if ($userCourse->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'status'      => 'nullable|integer',
            // 'user_score'  => 'nullable|string',
        ]);

        // timestamps logic
        if (isset($validated['status'])) {
            if ($validated['status'] == 1 && !$userCourse->started_at) {
                $validated['started_at'] = now();
            }

            if ($validated['status'] == 2 && !$userCourse->completed_at) {
                $validated['completed_at'] = now();
            }
        }

        $userCourse->update($validated);

        return response()->json([
            'message' => 'User course updated',
            'data' => $userCourse
        ]);
    }

    /**
     * User courses list
     */
    // public function myCourses()
    // {
    //     $courses = UserCourse::with('course')
    //         ->where('user_id', Auth::id())
    //         ->latest()
    //         ->get();

    //     return response()->json([
    //         'data' => $courses
    //     ]);
    // }
    public function myCourses(Request $request)
    {
        $user = Auth::user();

        $perPage = (int) $request->get('per_page', 15);
        $perPage = max(1, min($perPage, 50));

        $paginator = UserCourse::query()
            ->where('user_id', $user->id)
            ->where('status', '!=', 3)
            ->whereNull('completed_at')
            ->with([
                'course:id,title,accredite,small_thumbnail',
                'course.categories:id,text',
            ])
            ->latest()
            ->paginate($perPage);

        $items = $paginator->getCollection()->map(function (UserCourse $userCourse) {

            $course = $userCourse->course;

            if (!$course) {
                return null; // skip if no course (safety)
            }

            return [
                'id'         => $course->id,
                'title'      => $course->title,
                'accredite'  => $course->accredite,
                'thumbnail'  => $course->small_thumbnail,
                'status'     => (int) $userCourse->status,
                'categories' => $course->categories->pluck('text')->values()->all(),
            ];
        })->filter()->values(); // remove nulls

        $paginator->setCollection($items);

        return ApiResponse::success($paginator, 'My courses fetched successfully');
    }
}
