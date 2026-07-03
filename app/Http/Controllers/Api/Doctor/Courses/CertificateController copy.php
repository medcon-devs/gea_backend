<?php

namespace App\Http\Controllers\Api\Doctor\Courses;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\CloudinaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Helpers\EmailHelper;
use App\Models\UserCourse;
use App\Services\CertificateService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CertificateController extends Controller
{
    protected CloudinaryService $cloudinary;

    public function __construct(CloudinaryService $cloudinary)
    {
        $this->cloudinary = $cloudinary;
    }

    /**
     * Cloudinary folder: GEA/Courses/{course_name}/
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

    protected function upload(Request $request, string $field, string $folder, string $resourceType): ?string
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
     * POST/PUT /api/courses/{courseId}/certificate
     * Upload/replace certificate PDF + certificate thumbnail (optional)
     * And can also set layout params (optional)
     */
    public function upsert(Request $request, int $courseId)
    {
        try {
            $course = Course::find($courseId);
            if (! $course) {
                return ApiResponse::error('Course not found', 404);
            }

            $validated = $request->validate([
                // files (optional)
                'certificate'            => 'nullable|file|mimes:pdf|max:20480',
                'certificate_thumbnail'  => 'nullable|file|image|max:8192',

                // layout (optional)
                'certificate_name_x'         => 'nullable|numeric',
                'certificate_name_y'         => 'nullable|numeric',
                'certificate_name_font_size' => 'nullable|integer|min:1|max:200',
                'certificate_name_align'     => 'nullable|in:left,center,right',
                'certificate_name_page'      => 'nullable|integer|min:1|max:50',
            ]);

            $folder = $this->courseFolder($course->title);

            $data = [];

            // Replace certificate PDF if provided
            if ($request->hasFile('certificate')) {
                $this->deleteIfExists($course->certificate);

                $data['certificate'] = $this->upload($request, 'certificate', $folder, 'raw');
            }

            // Replace certificate thumbnail if provided
            if ($request->hasFile('certificate_thumbnail')) {
                $this->deleteIfExists($course->certificate_thumbnail);

                $data['certificate_thumbnail'] = $this->upload($request, 'certificate_thumbnail', $folder, 'image');
            }

            // Layout fields (only update if provided)
            foreach (
                [
                    'certificate_name_x',
                    'certificate_name_y',
                    'certificate_name_font_size',
                    'certificate_name_align',
                    'certificate_name_page',
                ] as $field
            ) {
                if (array_key_exists($field, $validated) && $validated[$field] !== null) {
                    $data[$field] = $validated[$field];
                }
            }

            if (! empty($data)) {
                // default page to 1 if align/x/y/font provided but page not set
                if (
                    (isset($data['certificate_name_x']) || isset($data['certificate_name_y']) || isset($data['certificate_name_font_size']) || isset($data['certificate_name_align']))
                    && ! isset($data['certificate_name_page'])
                ) {
                    $data['certificate_name_page'] = $course->certificate_name_page ?? 1;
                }

                $course->fill($data)->save();
            }

            return ApiResponse::success($course->fresh(), 'Certificate settings updated successfully');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * PUT /api/courses/{courseId}/certificate/layout
     * Update ONLY layout params (no files)
     */
    public function updateLayout(Request $request, int $courseId)
    {
        try {
            $course = Course::find($courseId);
            if (! $course) {
                return ApiResponse::error('Course not found', 404);
            }

            $validated = $request->validate([
                'certificate_name_x'         => 'required|numeric',
                'certificate_name_y'         => 'required|numeric',
                'certificate_name_font_size' => 'required|integer|min:1|max:200',
                'certificate_name_align'     => 'required|in:left,center,right',
                'certificate_name_page'      => 'nullable|integer|min:1|max:50',
            ]);

            $course->fill([
                'certificate_name_x'         => $validated['certificate_name_x'],
                'certificate_name_y'         => $validated['certificate_name_y'],
                'certificate_name_font_size' => $validated['certificate_name_font_size'],
                'certificate_name_align'     => $validated['certificate_name_align'],
                'certificate_name_page'      => $validated['certificate_name_page'] ?? ($course->certificate_name_page ?? 1),
            ])->save();

            return ApiResponse::success($course->fresh(), 'Certificate layout updated successfully');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * DELETE /api/courses/{courseId}/certificate
     * Deletes certificate PDF + thumbnail and clears layout fields (optional)
     */
    public function destroy(int $courseId)
    {
        try {
            $course = Course::find($courseId);
            if (! $course) {
                return ApiResponse::error('Course not found', 404);
            }

            $this->deleteIfExists($course->certificate);
            $this->deleteIfExists($course->certificate_thumbnail);

            $course->fill([
                'certificate'                => null,
                'certificate_thumbnail'      => null,
                'certificate_name_x'         => null,
                'certificate_name_y'         => null,
                'certificate_name_font_size' => null,
                'certificate_name_align'     => null,
                'certificate_name_page'      => 1,
            ])->save();

            return ApiResponse::success($course->fresh(), 'Certificate deleted successfully');
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    public function generateAndSend(
        Request $request,
        UserCourse $userCourse,
        CertificateService $certificateService
    ) {

        $request->validate([
            'user_score' => 'required|string|max:50',
        ]);
        $user = Auth::user();

        // 🔐 ownership check
        if ($userCourse->user_id !== $user->id) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        // ✅ course must be completed
        if ($userCourse->status !== 3) {
            return response()->json([
                'message' => 'Course not completed yet'
            ], 422);
        }

        $course = $userCourse->course;

        // ✅ certificate template must exist
        if (!$course->certificate) {
            return response()->json([
                'message' => 'Certificate template not configured'
            ], 422);
        }

        try {
            // 1️⃣ Generate PDF + upload
            $result = $certificateService->generate(
                course: $course,
                user: $user
            );

            // 2️⃣ Save to user_courses
            $userCourse->update([
                'user_score'       => $request->user_score,
                'certificate_url'  => $result['url'],
            ]);



            // 3️⃣ Send email with attachment
            EmailHelper::sendEmail(
                to: $user->email,
                toName: $user->name,
                data: [
                    'name' => $user->name,
                    'course' => $course->title,
                ],
                view: 'emails.certificate',
                subject: 'Your Course Certificate',
                attachments: [$result['local_path']]
            );

            // optional cleanup
            @unlink($result['local_path']);

            return response()->json([
                'message' => 'Certificate generated and sent successfully',
                'certificate_url' => $result['url'],
            ]);
        } catch (\Throwable $e) {
            Log::error('Certificate generation failed', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Failed to generate certificate'
            ], 500);
        }
    }

    public function myCertificates(Request $request)
    {
        $user = Auth::user();

        $perPage = (int) $request->get('per_page', 15);
        $perPage = max(1, min($perPage, 50));

        $paginator = Course::query()
            ->select(['id', 'title', 'accredite', 'small_thumbnail'])
            ->has('modules')
            ->whereHas('userCourses', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->whereNotNull('certificate_url'); // ✅ only with certificate
            })
            ->with([
                'categories:id,text',
                'userCourses' => function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                        ->whereNotNull('certificate_url')
                        ->select(['id', 'user_id', 'course_id', 'status', 'user_score', 'certificate_url', 'completed_at']);
                },
            ])
            ->orderByDesc('id')
            ->paginate($perPage);

        $items = $paginator->getCollection()->map(function (Course $course) {
            $uc = $course->userCourses->first(); // guaranteed exists

            return [
                'id'              => $course->id,
                'title'           => $course->title,
                'accredite'       => $course->accredite,
                'thumbnail'       => $course->small_thumbnail,
                'status'          => (int) $uc->status, // 1/2/3
                'user_score'      => $uc->user_score,
                'certificate_url' => $uc->certificate_url,
                'completed_at'    => $uc->completed_at,
                'categories'      => $course->categories->pluck('text')->values()->all(),
            ];
        });

        $paginator->setCollection($items);

        return ApiResponse::success($paginator, 'Certificates fetched successfully');
    }
}
