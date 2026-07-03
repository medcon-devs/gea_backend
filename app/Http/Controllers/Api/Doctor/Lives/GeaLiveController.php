<?php

namespace App\Http\Controllers\Api\Doctor\Lives;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\GeaLive;
use App\Models\GeaLiveBenefit;
use App\Models\GeaLiveFaculty;
use App\Models\GeaLiveRecording;
use App\Services\CloudinaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use App\Models\GeaLiveRegistration;
use Carbon\Carbon;

class GeaLiveController extends Controller
{
    protected CloudinaryService $cloudinary;

    public function __construct(CloudinaryService $cloudinary)
    {
        $this->cloudinary = $cloudinary;
    }

    protected function liveFolder(GeaLive $live): string
    {
        return 'GEA/Lives/' . Str::slug($live->title);
    }

    protected function recordingFolder(GeaLive $live): string
    {
        return $this->liveFolder($live) . '/Recordings';
    }

    protected function deleteIfExists(?string $url): void
    {
        if (! $url) return;

        try {
            $this->cloudinary->deleteByUrl($url);
        } catch (\Throwable $e) { /* optional log */
        }
    }

    public function index()
    {
        $lives = GeaLive::with(['benefits', 'faculties.faculty', 'recordings'])
            ->orderByDesc('start_at')
            ->paginate(20);

        return ApiResponse::success($lives, 'Lives fetched');
    }

    // public function getAllForDoctors()
    // {
    //     $all = GeaLive::query()
    //         ->select(['id', 'title', 'thumbnail', 'start_at', 'end_at', 'location', 'short_desc'])
    //         ->where('status', "published")
    //         ->latest()
    //         ->paginate(20);

    //     // transform paginated collection
    //     $all->getCollection()->transform(function ($item) {
    //         return [
    //             'id' => $item->id,
    //             'title' => $item->title,
    //             'thumbnail' => $item->thumbnail,
    //             'start_at' => $item->start_at,
    //             'end_at' => $item->end_at,
    //             'location' => $item->location,
    //             'short_desc' => $item->short_desc
    //         ];
    //     });

    //     return ApiResponse::success($all, 'Lives fetched successfully');
    // }

    public function getAllForDoctors()
{
    $all = GeaLive::query()
        ->select(['id', 'title', 'thumbnail', 'start_at', 'end_at', 'location', 'short_desc'])
        ->where('status', 'published')
        ->where('end_at', '>=', Carbon::now())
        ->latest()
        ->paginate(20);

    $all->getCollection()->transform(function ($item) {
        return [
            'id' => $item->id,
            'title' => $item->title,
            'thumbnail' => $item->thumbnail,
            'start_at' => $item->start_at,
            'end_at' => $item->end_at,
            'location' => $item->location,
            'short_desc' => $item->short_desc,
        ];
    });

    return ApiResponse::success($all, 'Lives fetched successfully');
}



    public function show($id)
    {
        $live = GeaLive::with(['benefits', 'faculties.faculty', 'recordings'])->find($id);
        if (! $live) return ApiResponse::error('Live not found', 404);

        return ApiResponse::success($live, 'Live details');
    }

    

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'thumbnail' => 'nullable|file|max:10240', // 10MB
            'start_at' => 'required|date',
            'end_at' => 'nullable|date|after_or_equal:start_at',
            'location' => 'nullable|string|max:255',
            'short_desc' => 'nullable|string|max:255',
            'desc_html' => 'nullable|string',
            'status' => 'nullable|in:draft,published,cancelled',

            // Teams
            'ms_webinar_id' => 'nullable|string|max:255',
            'ms_registration_portal_url' => 'nullable|string|max:2048',
        ]);

        return DB::transaction(function () use ($request, $data) {
            $live = GeaLive::create($data);

            // upload thumbnail
            if ($request->hasFile('thumbnail')) {
                $upload = $this->cloudinary->uploadFile(
                    $request->file('thumbnail'),
                    ['folder' => $this->liveFolder($live)]
                );
                $live->thumbnail = $upload['secure_url'] ?? $upload['url'];
                $live->save();
            }

            return ApiResponse::success($live->load(['benefits', 'faculties.faculty']), 'Live created', 201);
        });
    }

    public function update(Request $request, $id)
    {
        $live = GeaLive::find($id);
        if (! $live) return ApiResponse::error('Live not found', 404);

        $data = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'thumbnail' => 'nullable|file|max:10240',
            'start_at' => 'sometimes|required|date',
            'end_at' => 'nullable|date',
            'location' => 'nullable|string|max:255',
            'short_desc' => 'nullable|string|max:255',
            'desc_html' => 'nullable|string',
            'status' => 'nullable|in:draft,published,cancelled',

            'ms_webinar_id' => 'nullable|string|max:255',
            'ms_registration_portal_url' => 'nullable|string|max:2048',
        ]);

        return DB::transaction(function () use ($request, $live, $data) {
            $oldThumb = $live->thumbnail;

            $live->fill($data)->save();

            if ($request->hasFile('thumbnail')) {
                $upload = $this->cloudinary->uploadFile(
                    $request->file('thumbnail'),
                    ['folder' => $this->liveFolder($live)]
                );
                $live->thumbnail = $upload['secure_url'] ?? $upload['url'];
                $live->save();

                // delete old after success
                $this->deleteIfExists($oldThumb);
            }

            return ApiResponse::success($live->load(['benefits', 'faculties.faculty']), 'Live updated');
        });
    }

    public function destroy($id)
    {
        $live = GeaLive::find($id);
        if (! $live) return ApiResponse::error('Live not found', 404);

        $thumb = $live->thumbnail;
        $live->delete();
        $this->deleteIfExists($thumb);

        return ApiResponse::success(null, 'Live deleted');
    }

    // Optional: update benefits in bulk
    public function upsertBenefits(Request $request, $id)
    {
        $live = GeaLive::find($id);
        if (! $live) return ApiResponse::error('Live not found', 404);

        $payload = $request->validate([
            'benefits' => 'required|array',
            'benefits.*.id' => 'nullable|integer',
            'benefits.*.text' => 'required|string',
            'benefits.*.sort_order' => 'nullable|integer|min:0',
        ]);

        DB::transaction(function () use ($live, $payload) {
            $ids = [];

            foreach ($payload['benefits'] as $b) {
                $model = isset($b['id'])
                    ? GeaLiveBenefit::where('live_id', $live->id)->where('id', $b['id'])->first()
                    : null;

                if (! $model) {
                    $model = new GeaLiveBenefit(['live_id' => $live->id]);
                }

                $model->text = $b['text'];
                $model->sort_order = $b['sort_order'] ?? 0;
                $model->save();

                $ids[] = $model->id;
            }

            GeaLiveBenefit::where('live_id', $live->id)->whereNotIn('id', $ids)->delete();
        });

        return ApiResponse::success($live->load('benefits'), 'Benefits updated');
    }

    // Optional: update faculties in bulk
    public function upsertFaculties(Request $request, $id)
    {
        $live = GeaLive::find($id);
        if (! $live) return ApiResponse::error('Live not found', 404);

        $payload = $request->validate([
            'faculties' => 'required|array',
            'faculties.*.faculty_id' => 'required|integer',
            'faculties.*.sort_order' => 'nullable|integer|min:0',
        ]);

        DB::transaction(function () use ($live, $payload) {
            // wipe and insert (simple + keeps ordering clean)
            GeaLiveFaculty::where('live_id', $live->id)->delete();

            foreach ($payload['faculties'] as $f) {
                GeaLiveFaculty::create([
                    'live_id' => $live->id,
                    'faculty_id' => $f['faculty_id'],
                    'sort_order' => $f['sort_order'] ?? 0,
                ]);
            }
        });

        return ApiResponse::success($live->load('faculties.faculty'), 'Faculties updated');
    }



    public function upsertRecordings(Request $request, $id)
    {
        $live = GeaLive::find($id);
        if (! $live) return ApiResponse::error('Live not found', 404);

        $payload = $request->validate([
            'recordings' => 'required|array|min:1',
            'recordings.*.id' => 'nullable|integer',
            'recordings.*.recording_url' => 'nullable|string|max:2048',
            'recordings.*.recording' => 'nullable|file|max:512000', // 500MB (adjust)
            'recordings.*.sort_order' => 'nullable|integer|min:0',
        ]);

        // must have either file or url for each item
        foreach ($payload['recordings'] as $i => $row) {
            $hasUrl  = !empty($row['recording_url']);
            $hasFile = $request->hasFile("recordings.$i.recording");
            if (! $hasUrl && ! $hasFile) {
                return ApiResponse::error("recordings.$i must include recording_url or recording file", 422);
            }
        }

        DB::transaction(function () use ($live, $request, $payload) {

            $keptIds = [];

            foreach ($payload['recordings'] as $i => $r) {

                $model = isset($r['id'])
                    ? GeaLiveRecording::where('live_id', $live->id)->where('id', $r['id'])->first()
                    : null;

                if (! $model) {
                    $model = new GeaLiveRecording(['live_id' => $live->id]);
                }

                $oldUrl = $model->recording_url;

                // If file exists, upload to Cloudinary
                if ($request->hasFile("recordings.$i.recording")) {
                    $upload = $this->cloudinary->uploadFile(
                        $request->file("recordings.$i.recording"),
                        [
                            'folder' => $this->recordingFolder($live),
                            'resource_type' => 'auto',
                        ]
                    );

                    $model->recording_url = $upload['secure_url'] ?? $upload['url'];

                    // delete old after successful upload/save (below)
                } else {
                    // otherwise accept recording_url from request
                    $model->recording_url = $r['recording_url'];
                }

                $model->sort_order = $r['sort_order'] ?? 0;
                $model->save();

                // delete replaced old file if changed
                if ($oldUrl && $oldUrl !== $model->recording_url) {
                    $this->deleteIfExists($oldUrl);
                }

                $keptIds[] = $model->id;
            }

            // Delete removed recordings + remove Cloudinary files
            $toDelete = GeaLiveRecording::where('live_id', $live->id)
                ->whereNotIn('id', $keptIds)
                ->get();

            foreach ($toDelete as $rec) {
                $this->deleteIfExists($rec->recording_url);
            }

            GeaLiveRecording::where('live_id', $live->id)
                ->whereNotIn('id', $keptIds)
                ->delete();
        });

        return ApiResponse::success($live->load('recordings'), 'Recordings updated');
    }


    public function deleteRecording($liveId, $recordingId)
    {
        $live = GeaLive::find($liveId);
        if (! $live) return ApiResponse::error('Live not found', 404);

        $rec = GeaLiveRecording::where('live_id', $live->id)->where('id', $recordingId)->first();
        if (! $rec) return ApiResponse::error('Recording not found', 404);

        $url = $rec->recording_url;
        $rec->delete();
        $this->deleteIfExists($url);

        return ApiResponse::success(null, 'Recording deleted');
    }


    public function showForDoctor($id)
    {
        $user = Auth::user();
    
        $live = GeaLive::with([
            'benefits',
            'faculties.faculty',
            'recordings',
        ])
            ->where('status', 'published')
            ->find($id);
    
        if (! $live) {
            return ApiResponse::error('Live not found', 404);
        }
    
        // ✅ Flatten faculties: move sort_order next to faculty fields
        $live->setRelation(
            'faculties',
            $live->faculties->map(function ($item) {
                return [
                    'id' => $item->faculty?->id,
                    'name' => $item->faculty?->name,
                    'speciality' => $item->faculty?->speciality,
                    'place_of_work' => $item->faculty?->place_of_work,
                    'location' => $item->faculty?->location,
                    'image' => $item->faculty?->image,
                    'sort_order' => $item->sort_order,
                ];
            })->values()
        );
    
        // current doctor's registration (if any)
        $registration = GeaLiveRegistration::where('live_id', $live->id)
            ->where('user_id', $user->id)
            ->latest('id')
            ->first();
    
        $joinUrl = $registration?->ms_join_web_url;
    
        $isRegistered = (bool) $registration;
    
        $now = now();
        $canJoin = $isRegistered
            && ! empty($joinUrl)
            && ($live->start_at?->copy()->subMinutes(15) <= $now)
            && ($live->end_at ? $now <= $live->end_at->copy()->addMinutes(30) : true);
    
        $canRegister = ! empty($live->ms_webinar_id)
            && ($live->start_at ? $now < $live->start_at : true);
    
        return ApiResponse::success([
            'live' => $live,
            'registration' => $registration,
            'is_registered' => $isRegistered,
            'join_url' => $joinUrl,
            'can_register' => $canRegister,
            'can_join' => $canJoin,
        ], 'Live details for doctor');
    }
    
}
