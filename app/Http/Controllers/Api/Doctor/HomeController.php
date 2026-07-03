<?php

namespace App\Http\Controllers\Api\Doctor;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\UserCourse;
use App\Models\GeaLive;
use App\Models\Mythbuster;
use App\Models\Radar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    /**
     * GET /api/doctor/home
     */
    public function indexH(Request $request)
    {
        try {
            $user = Auth::user();

            $radars = Radar::query()
            ->select(['id', 'title', 'content','banner'])
            ->orderByDesc('id')
            ->limit(2)
            ->get()
            
            ->values();
            // ✅ last 2 mythbusters
            $mythbusters = Mythbuster::query()
                ->select(['id', 'title', 'video'])
                ->orderByDesc('id')
                ->limit(2)
                ->get()
                ->map(fn($m) => [
                    'id' => $m->id,
                    'title' => $m->title,
                    'video' => $m->video,
                ])
                ->values();

            // ✅ last 2 courses (same status logic as allCourses: default 0)
            $courses = Course::query()
                ->select(['id', 'title', 'accredite','small_thumbnail'])
                ->has('modules') // same filtering style you use elsewhere
                ->with([
                    'userCourses' => function ($q) use ($user) {
                        $q->where('user_id', $user->id)
                            ->select(['id', 'user_id', 'course_id', 'status']);
                    },
                ])
                ->orderByDesc('id')
                ->limit(2)
                ->get()
                ->map(function (Course $course) {
                    $uc = $course->userCourses->first(); // may be null
                    $apiStatus = $uc ? (int) $uc->status : 0; // ✅ EXACT same as allCourses

                    return [
                        'id' => $course->id,
                        'title' => $course->title,
                        'status' => $apiStatus,
                        'accredited' => $course->accredite,
                        'small_thumbnail' => $course->small_thumbnail,
                    ];
                })
                ->values();

            return ApiResponse::success([
                'mythbusters' => $mythbusters,
                'courses' => $courses,
                'radar' => $radars,
                'insight-bited' => null,
            ], 'Home data fetched successfully');
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }


    public function layout(Request $request)
    {
        try {
            $user = Auth::user();
            $now = now();

            // ✅ counts (match your logic: status 1 = enrolled, 2 = started)
            $enrolledCount = UserCourse::query()
                ->where('user_id', $user->id)
                ->where('status', 1)
                ->count();

            $startedCount = UserCourse::query()
                ->where('user_id', $user->id)
                ->where('status', 2)
                ->count();

            /**
             * ✅ upcoming event:
             * - only published
             * - still in future (start_at or end_at after now)
             * - closest to now (soonest time)
             */
            $upcoming = GeaLive::query()
                ->select(['id', 'title', 'start_at', 'end_at'])
                ->where('status', 'published')
                ->where(function ($q) use ($now) {
                    $q->where('start_at', '>', $now)
                        ->orWhere(function ($q2) use ($now) {
                            $q2->whereNotNull('end_at')
                                ->where('end_at', '>', $now);
                        });
                })
                // order by the nearest "next moment"
                ->orderByRaw("CASE 
                    WHEN start_at > ? THEN start_at
                    WHEN end_at   > ? THEN end_at
                    ELSE start_at
                END ASC", [$now, $now])
                ->first();

            $upcomingEvent = $upcoming ? [
                'id' => $upcoming->id,
                'title' => $upcoming->title,
                'start_at' => $upcoming->start_at,
                'end_at' => $upcoming->end_at,
            ] : null;
                $totalCount= $enrolledCount+$startedCount;
            return ApiResponse::success([
                'courses' => [
                    'enrolled_count' => $enrolledCount,
                    'started_count' => $startedCount,
                    'total_count'=> $totalCount,

                ],
                'upcomingEvent' => $upcomingEvent,
            ], 'Layout fetched successfully');
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }
}
