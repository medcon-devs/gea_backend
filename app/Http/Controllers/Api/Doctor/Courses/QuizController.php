<?php

namespace App\Http\Controllers\Api\Doctor\Courses;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\UserCompletedQuiz;
use Illuminate\Support\Facades\Auth;

class QuizController extends Controller
{
    /**
     * GET /api/quizes
     * Optional: ?course_id=1
     */
    public function index()
    {
        $request = request();

        $query = Quiz::with('options');

        if ($request->filled('course_id')) {
            $query->where('course_id', $request->integer('course_id'));
        }

        $quizes = $query
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return ApiResponse::success($quizes, 'Quizzes fetched successfully');
    }

    // public function indexByCourse(Request $request)
    // {
    //     try {
    //         $validated = $request->validate([
    //             'course_id' => 'required|integer|exists:courses,id',
    //         ]);

    //         $quizes = Quiz::with('options')
    //             ->where('course_id', $validated['course_id'])
    //             ->orderBy('sort_order')
    //             ->orderBy('id')
    //             ->get();

    //         return ApiResponse::success($quizes, 'Quizzes fetched successfully');
    //     } catch (\Illuminate\Validation\ValidationException $e) {
    //         return ApiResponse::error('Validation error', 422, $e->errors());
    //     } catch (\Throwable $e) {
    //         return ApiResponse::error($e->getMessage(), 500);
    //     }
    // }
    public function indexByCourse(Request $request)
    {
        try {
            $validated = $request->validate([
                'course_id' => 'required|integer|exists:courses,id',
            ]);

            $quizes = Quiz::with('options')
                ->where('course_id', $validated['course_id'])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(function ($quiz) {

                    // collect correct answers
                    $correctAnswers = $quiz->options
                        ->where('is_correct', true)
                        ->pluck('option_text')
                        ->values();

                    return [
                        'id' => $quiz->id,
                        'course_id' => $quiz->course_id,
                        'question' => $quiz->question,
                        'sort_order' => $quiz->sort_order,

                        'options' => $quiz->options->map(function ($opt) {
                            return [
                                'id' => $opt->id,
                                'option_text' => $opt->option_text,
                                'is_correct' => $opt->is_correct,
                                'sort_order' => $opt->sort_order,
                            ];
                        }),

                        // ✅ new field
                        'correct_answers' => $correctAnswers,
                    ];
                });

            return ApiResponse::success($quizes, 'Quizzes fetched successfully');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * POST /api/quizes
     *
     * Body (JSON or form-data):
     * {
     *   "course_id": 1,
     *   "question": "What is the normal heart rate?",
     *   "sort_order": 1,
     *   "options": [
     *     { "option_text": "60–100 bpm", "is_correct": true,  "sort_order": 1 },
     *     { "option_text": "30–50 bpm",  "is_correct": false, "sort_order": 2 }
     *   ]
     * }
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'course_id'  => 'required|integer|exists:courses,id',
                'question'   => 'required|string',
                'sort_order' => 'nullable|integer',

                'options'                    => 'required|array|min:1',
                'options.*.option_text'      => 'required|string',
                'options.*.is_correct'       => 'required|boolean',
                'options.*.sort_order'       => 'nullable|integer',
            ]);

            $quiz = DB::transaction(function () use ($validated) {
                $quiz = Quiz::create([
                    'course_id'  => $validated['course_id'],
                    'question'   => $validated['question'],
                    'sort_order' => $validated['sort_order'] ?? 0,
                ]);

                $optionsData = collect($validated['options'])->map(
                    fn($opt, $idx) => [
                        'option_text' => $opt['option_text'],
                        'is_correct'  => $opt['is_correct'],
                        'sort_order'  => $opt['sort_order'] ?? ($idx + 1),
                    ]
                )->all();

                $quiz->options()->createMany($optionsData);

                return $quiz;
            });

            $quiz->load('options');

            return ApiResponse::success($quiz, 'Quiz created successfully', 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * GET /api/quizes/{id}
     */
    public function show(int $id)
    {
        $quiz = Quiz::with(['options', 'completions'])->find($id);

        if (! $quiz) {
            return ApiResponse::error('Quiz not found', 404);
        }

        return ApiResponse::success($quiz, 'Quiz fetched successfully');
    }

    /**
     * PUT /api/quizes/{id}
     *
     * - Only non-null fields are updated.
     * - If "options" key exists → old options are deleted and replaced.
     *
     * Body example:
     * {
     *   "question": "Updated question?",
     *   "sort_order": 2,
     *   "options": [
     *     { "option_text": "New A", "is_correct": false, "sort_order": 1 },
     *     { "option_text": "New B", "is_correct": true,  "sort_order": 2 }
     *   ]
     * }
     */
    public function updateById(Request $request, int $id)
    {
        try {
            $quiz = Quiz::find($id);

            if (! $quiz) {
                return ApiResponse::error('Quiz not found', 404);
            }

            $validated = $request->validate([
                'course_id'  => 'nullable|integer|exists:courses,id',
                'question'   => 'nullable|string',
                'sort_order' => 'nullable|integer',

                'options'               => 'nullable|array',
                'options.*.option_text' => 'required_with:options|string',
                'options.*.is_correct'  => 'required_with:options|boolean',
                'options.*.sort_order'  => 'nullable|integer',
            ]);

            $quiz = DB::transaction(function () use ($quiz, $validated) {

                // update basic fields (only non-null)
                $data = [];

                foreach (['course_id', 'question', 'sort_order'] as $field) {
                    if (array_key_exists($field, $validated) && $validated[$field] !== null) {
                        $data[$field] = $validated[$field];
                    }
                }

                if (! empty($data)) {
                    $quiz->fill($data);
                    $quiz->save();
                }

                // if options key exists → replace all options
                if (array_key_exists('options', $validated)) {
                    $quiz->options()->delete();

                    if (! empty($validated['options'])) {
                        $optionsData = collect($validated['options'])->map(
                            fn($opt, $idx) => [
                                'option_text' => $opt['option_text'],
                                'is_correct'  => $opt['is_correct'],
                                'sort_order'  => $opt['sort_order'] ?? ($idx + 1),
                            ]
                        )->all();

                        $quiz->options()->createMany($optionsData);
                    }
                }

                return $quiz;
            });

            $quiz->load('options');

            return ApiResponse::success($quiz, 'Quiz updated successfully');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * DELETE /api/quizes/{id}
     */
    public function destroy(int $id)
    {
        try {
            $quiz = Quiz::find($id);

            if (! $quiz) {
                return ApiResponse::error('Quiz not found', 404);
            }

            DB::transaction(function () use ($quiz) {
                // delete options & completions
                $quiz->options()->delete();
                $quiz->completions()->delete();

                $quiz->delete();
            });

            return ApiResponse::success(null, 'Quiz deleted successfully', 200);
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    public function complete(Request $request, int $id)
    {
        try {
            $quiz = Quiz::with('options')->find($id);

            if (! $quiz) {
                return ApiResponse::error('Quiz not found', 404);
            }

            $validated = $request->validate([
                'answers'   => 'required|array|min:1',
                'answers.*' => 'required|string|max:500',
            ]);

            $userId = Auth::id();

            // ✅ store or update completion (unique per user+quiz)
            $completion = UserCompletedQuiz::updateOrCreate(
                [
                    'user_id' => $userId,
                    'quiz_id' => $quiz->id,
                ],
                [
                    'answers' => $validated['answers'],
                ]
            );

            return ApiResponse::success($completion, 'Quiz marked as completed successfully');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    public function storeBulk(Request $request)
    {
        try {
            $validated = $request->validate([
                'course_id' => 'required|integer|exists:courses,id',
                'quizes' => 'required|array|min:1',

                'quizes.*.question' => 'required|string',
                'quizes.*.sort_order' => 'nullable|integer',

                'quizes.*.options' => 'required|array|min:1',
                'quizes.*.options.*.option_text' => 'required|string',
                'quizes.*.options.*.is_correct' => 'required|boolean',
                'quizes.*.options.*.sort_order' => 'nullable|integer',

                // Optional: allow only ONE correct for single-choice quizzes
                'quizes.*.type' => 'nullable|in:single,multiple',
            ]);

            $created = DB::transaction(function () use ($validated) {

                $createdQuizes = [];

                foreach ($validated['quizes'] as $qIndex => $q) {

                    // Optional: enforce "single" has exactly 1 correct
                    if (($q['type'] ?? null) === 'single') {
                        $correctCount = collect($q['options'])->where('is_correct', true)->count();
                        if ($correctCount !== 1) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                "quizes.$qIndex.options" => ["Single type quiz must have exactly 1 correct option."],
                            ]);
                        }
                    }

                    $quiz = Quiz::create([
                        'course_id' => $validated['course_id'],
                        'question' => $q['question'],
                        'sort_order' => $q['sort_order'] ?? 0,
                    ]);

                    $optionsData = collect($q['options'])->map(
                        fn($opt, $idx) => [
                            'option_text' => $opt['option_text'],
                            'is_correct'  => (bool) $opt['is_correct'],
                            'sort_order'  => $opt['sort_order'] ?? ($idx + 1),
                        ]
                    )->all();

                    $quiz->options()->createMany($optionsData);

                    $createdQuizes[] = $quiz->load('options');
                }

                return $createdQuizes;
            });

            return ApiResponse::success($created, 'Quizzes created successfully', 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return ApiResponse::error('Validation error', 422, $e->errors());
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }
}
