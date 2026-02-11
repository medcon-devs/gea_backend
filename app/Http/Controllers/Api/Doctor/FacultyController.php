<?php

namespace App\Http\Controllers\Api\Doctor;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Faculty;
use App\Services\CloudinaryService;
use Illuminate\Http\Request;

class FacultyController extends Controller
{

    protected CloudinaryService $cloudinary;

    public function __construct(CloudinaryService $cloudinary)
    {
        // throw new \Exception('Not implemented');
        $this->cloudinary = $cloudinary;
    }
    //

    public function index()
    {
        $faculties = Faculty::all();

        return ApiResponse::success($faculties, 'Faculties fetched successfully');
    }


    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name'          => 'nullable|string|max:255',
                'speciality'    => 'nullable|string|max:255',
                'place_of_work' => 'nullable|string|max:255',
                'location'      => 'nullable|string|max:255',
                'image'         => 'nullable|file|image|max:4096',
            ]);

            $imageUrl = null;

            if ($request->hasFile('image')) {
                $upload = $this->cloudinary->uploadFile(
                    $request->file('image'),
                    ['folder' => 'faculties']
                );

                $imageUrl = $upload['secure_url'] ?? $upload['url'] ?? null;
            }

            $faculty = Faculty::create([
                'name'          => $validated['name']          ?? null,
                'speciality'    => $validated['speciality']    ?? null,
                'place_of_work' => $validated['place_of_work'] ?? null,
                'location'      => $validated['location']      ?? null,
                'image'         => $imageUrl,
            ]);

            return ApiResponse::success($faculty, 'Faculty created successfully', 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            // optional: log error
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    // GET /api/faculties/{faculty}
    public function show(int $id)
    {
        $faculty = Faculty::find($id);

        if (! $faculty) {
            return ApiResponse::error('Faculty not found', 404);
        }

        return ApiResponse::success($faculty, 'Faculty fetched successfully');
    }


    // PUT/PATCH /api/faculties/{faculty}
    public function updateById(Request $request, int $id)
    {
        try {
            $faculty = Faculty::findOrFail($id);

            $validated = $request->validate([
                'name'          => 'nullable|string|max:255',
                'speciality'    => 'nullable|string|max:255',
                'place_of_work' => 'nullable|string|max:255',
                'location'      => 'nullable|string|max:255',
                'image'         => 'nullable|file|image|max:4096',
            ]);

            $data = [];

            // 🔹 For normal fields: update only if value is NOT null
            foreach (['name', 'speciality', 'place_of_work', 'location'] as $field) {
                if (array_key_exists($field, $validated) && $validated[$field] !== null) {
                    // field is present AND not null → update it
                    $data[$field] = $validated[$field];
                }
                // if field is missing OR null → ignore → keep old value
            }

            // 🔹 Image: ONLY if a new file is sent
            if ($request->hasFile('image')) {
                if ($faculty->image) {
                    try {
                        $this->cloudinary->deleteByUrl($faculty->image);
                    } catch (\Throwable $e) {
                        // optional: log, but don't fail
                    }
                }

                $upload = $this->cloudinary->uploadFile(
                    $request->file('image'),
                    ['folder' => 'faculties']
                );

                $data['image'] = $upload['secure_url'] ?? $upload['url'] ?? null;
            }

            // apply changes
            if (!empty($data)) {
                $faculty->update($data);
                $faculty->refresh();
            }

            return ApiResponse::success($faculty, 'Faculty updated successfully');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }





    // DELETE /api/faculties/{faculty}
    public function destroy(Faculty $faculty)
    {
        try {
            if ($faculty->image) {
                try {
                    $this->cloudinary->deleteByUrl($faculty->image);
                } catch (\Throwable $e) {
                    // ignore / log
                }
            }

            $faculty->delete();

            return ApiResponse::success(null, 'Faculty deleted successfully', 200);
        } catch (\Throwable $e) {
            return ApiResponse::error('Something went wrong while deleting faculty', 500);
        }
    }
}
