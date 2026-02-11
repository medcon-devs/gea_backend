<?php

namespace App\Http\Controllers\Api\Doctor\Courses;

use App\Http\Controllers\Controller;
use App\Models\UserCourse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
                'course_id'=> $request->course_id,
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
    public function myCourses()
    {
        $courses = UserCourse::with('course')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return response()->json([
            'data' => $courses
        ]);
    }
}
