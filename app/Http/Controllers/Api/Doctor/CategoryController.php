<?php

namespace App\Http\Controllers\Api\Doctor;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * GET /api/categories
     */
    public function index()
    {
        $categories = Category::orderBy('sort_order')->get();

        return ApiResponse::success($categories, 'Categories fetched successfully');
    }

    /**
     * POST /api/categories
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'text'       => 'required|string|max:255',
                'sort_order' => 'nullable|integer',
            ]);

            $category = Category::create([
                'text'       => $validated['text'],
                'sort_order' => $validated['sort_order'] ?? 0,
            ]);

            return ApiResponse::success($category, 'Category created successfully', 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * GET /api/categories/{id}
     */
    public function show(int $id)
    {
        $category = Category::find($id);

        if (! $category) {
            return ApiResponse::error('Category not found', 404);
        }

        return ApiResponse::success($category, 'Category fetched successfully');
    }

    /**
     * PUT/PATCH /api/categories/{id}
     * Only non-null fields will be updated; others stay as they are.
     */
    public function updateById(Request $request, int $id)
    {
        try {
            $category = Category::find($id);

            if (! $category) {
                return ApiResponse::error('Category not found', 404);
            }

            $validated = $request->validate([
                'text'       => 'nullable|string|max:255',
                'sort_order' => 'nullable|integer',
            ]);

            $data = [];

            // update only non-null fields
            foreach (['text', 'sort_order'] as $field) {
                if (array_key_exists($field, $validated) && $validated[$field] !== null) {
                    $data[$field] = $validated[$field];
                }
            }

            if (! empty($data)) {
                $category->fill($data);
                $category->save();
            }

            return ApiResponse::success($category->fresh(), 'Category updated successfully');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * DELETE /api/categories/{id}
     */
    public function destroy(int $id)
    {
        try {
            $category = Category::find($id);

            if (! $category) {
                return ApiResponse::error('Category not found', 404);
            }

            $category->delete();

            return ApiResponse::success(null, 'Category deleted successfully', 200);
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }


    public function usedInCourses()
    {
        // only categories that have at least one related course
        $categories = Category::whereHas('courses')
            ->withCount('courses')          // optional: how many courses use this category
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return ApiResponse::success($categories, 'Categories used in courses fetched successfully');
    }
}
