<?php

namespace App\Http\Controllers\Api\Doctor\Lives;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\GeaLive;
use App\Models\GeaLiveRegistrationQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GeaLiveRegistrationQuestionController extends Controller
{
    /**
     * GET /api/doctor/lives/{liveId}/registration-questions
     * Admin/Doctor panel usage (full list)
     */
    public function indexById(int $liveId)
    {
        try {
            $live = GeaLive::find($liveId);
            if (! $live) return ApiResponse::error('Live not found', 404);

            $items = GeaLiveRegistrationQuestion::query()
                ->where('live_id', $live->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id','live_id','title','key','id_value','sort_order','is_active','created_at']);

            return ApiResponse::success($items, 'Registration questions fetched');
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * GET /api/doctor/lives/{liveId}/registration-questions/public
     * For frontend form (only active)
     */
    public function publicList(int $liveId)
    {
        try {
            $live = GeaLive::find($liveId);
            if (! $live) return ApiResponse::error('Live not found', 404);

            $items = GeaLiveRegistrationQuestion::query()
                ->where('live_id', $live->id)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id','title','key']); // keep minimal for form

            return ApiResponse::success($items, 'Registration questions fetched');
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * POST /api/doctor/lives/{liveId}/registration-questions
     */
    public function store(Request $request, int $liveId)
    {
        try {
            $live = GeaLive::find($liveId);
            if (! $live) return ApiResponse::error('Live not found', 404);

            $data = $request->validate([
                'title' => 'required|string|max:255',
                'key' => 'nullable|string|max:255', // phone/speciality/place_of_work/country
                'id_value' => 'required|uuid',
                'sort_order' => 'nullable|integer|min:0',
                'is_active' => 'nullable|boolean',
            ]);

            // unique per live (safe)
            $exists = GeaLiveRegistrationQuestion::query()
                ->where('live_id', $live->id)
                ->where('id_value', $data['id_value'])
                ->exists();

            if ($exists) {
                return ApiResponse::error('This question id_value already exists for this live', 422);
            }

            $q = GeaLiveRegistrationQuestion::create([
                'live_id' => $live->id,
                'title' => $data['title'],
                'key' => $data['key'] ?? null,
                'id_value' => $data['id_value'],
                'sort_order' => $data['sort_order'] ?? 0,
                'is_active' => array_key_exists('is_active', $data) ? (bool)$data['is_active'] : true,
            ]);

            return ApiResponse::success($q, 'Registration question created', 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * PUT/PATCH /api/doctor/lives/{liveId}/registration-questions/{questionId}
     */
    public function update(Request $request, int $liveId, int $questionId)
    {
        try {
            $live = GeaLive::find($liveId);
            if (! $live) return ApiResponse::error('Live not found', 404);

            $q = GeaLiveRegistrationQuestion::query()
                ->where('live_id', $live->id)
                ->where('id', $questionId)
                ->first();

            if (! $q) return ApiResponse::error('Registration question not found', 404);

            $data = $request->validate([
                'title' => 'sometimes|required|string|max:255',
                'key' => 'nullable|string|max:255',
                'id_value' => 'sometimes|required|uuid',
                'sort_order' => 'nullable|integer|min:0',
                'is_active' => 'nullable|boolean',
            ]);

            // prevent duplicate id_value within same live
            if (isset($data['id_value'])) {
                $dup = GeaLiveRegistrationQuestion::query()
                    ->where('live_id', $live->id)
                    ->where('id_value', $data['id_value'])
                    ->where('id', '!=', $q->id)
                    ->exists();

                if ($dup) {
                    return ApiResponse::error('This question id_value already exists for this live', 422);
                }
            }

            $q->fill([
                'title' => $data['title'] ?? $q->title,
                'key' => array_key_exists('key', $data) ? $data['key'] : $q->key,
                'id_value' => $data['id_value'] ?? $q->id_value,
                'sort_order' => array_key_exists('sort_order', $data) ? ($data['sort_order'] ?? 0) : $q->sort_order,
                'is_active' => array_key_exists('is_active', $data) ? (bool)$data['is_active'] : $q->is_active,
            ]);

            $q->save();

            return ApiResponse::success($q, 'Registration question updated');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * POST /api/doctor/lives/{liveId}/registration-questions/bulk
     * Replace all questions for a live (easiest for admin UI)
     */
    public function bulkUpsert(Request $request, int $liveId)
    {
        try {
            $live = GeaLive::find($liveId);
            if (! $live) return ApiResponse::error('Live not found', 404);

            $payload = $request->validate([
                'questions' => 'required|array|min:1',
                'questions.*.id' => 'nullable|integer',
                'questions.*.title' => 'required|string|max:255',
                'questions.*.key' => 'nullable|string|max:255',
                'questions.*.id_value' => 'required|uuid',
                'questions.*.sort_order' => 'nullable|integer|min:0',
                'questions.*.is_active' => 'nullable|boolean',
            ]);

            DB::transaction(function () use ($live, $payload) {
                // wipe & insert (simple + ensures ordering)
                GeaLiveRegistrationQuestion::where('live_id', $live->id)->delete();

                $now = now();

                $rows = collect($payload['questions'])->map(function ($q, $idx) use ($live, $now) {
                    return [
                        'live_id' => $live->id,
                        'title' => $q['title'],
                        'key' => $q['key'] ?? null,
                        'id_value' => $q['id_value'],
                        'sort_order' => $q['sort_order'] ?? ($idx + 1),
                        'is_active' => array_key_exists('is_active', $q) ? (bool)$q['is_active'] : true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                })->all();

                GeaLiveRegistrationQuestion::insert($rows);
            });

            $items = GeaLiveRegistrationQuestion::query()
                ->where('live_id', $live->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            return ApiResponse::success($items, 'Registration questions saved');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * DELETE /api/doctor/lives/{liveId}/registration-questions/{questionId}
     */
    public function destroy(int $liveId, int $questionId)
    {
        try {
            $q = GeaLiveRegistrationQuestion::query()
                ->where('live_id', $liveId)
                ->where('id', $questionId)
                ->first();

            if (! $q) return ApiResponse::error('Registration question not found', 404);

            $q->delete();

            return ApiResponse::success(null, 'Registration question deleted');
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }
}
