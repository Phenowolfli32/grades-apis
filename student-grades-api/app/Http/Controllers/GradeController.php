<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;

class GradeController extends Controller
{
    private function getGrades(): array
    {
        return Cache::get('grades', [
            1 => ['id' => 1, 'student_name' => 'Alice Banda',  'subject' => 'Mathematics', 'score' => 88],
            2 => ['id' => 2, 'student_name' => 'Bob Phiri',    'subject' => 'English',      'score' => 95],
            3 => ['id' => 3, 'student_name' => 'Carol Mwale',  'subject' => 'Science',      'score' => 62],
        ]);
    }

    private function saveGrades(array $grades): void
    {
        Cache::forever('grades', $grades);
    }

    private function getNextId(): int
    {
        return Cache::get('next_grade_id', 4);
    }

    private function incrementNextId(): void
    {
        Cache::forever('next_grade_id', $this->getNextId() + 1);
    }

    public function index(): JsonResponse
    {
        $grades = array_values(
            array_map(fn($g) => $this->withGradeLetter($g), $this->getGrades())
        );
        return response()->json(['data' => $grades], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), $this->rules());
        if ($validator->fails()) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $nextId = $this->getNextId();
        $grade = [
            'id'           => $nextId,
            'student_name' => $request->input('student_name'),
            'subject'      => $request->input('subject'),
            'score'        => (int) $request->input('score'),
        ];

        $grades = $this->getGrades();
        $grades[$nextId] = $grade;
        $this->saveGrades($grades);
        $this->incrementNextId();

        return response()->json([
            'message' => 'Grade created successfully.',
            'data'    => $this->withGradeLetter($grade),
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $grades = $this->getGrades();
        if (! isset($grades[$id])) {
            return response()->json(['message' => 'Grade not found.'], 404);
        }
        return response()->json([
            'data' => $this->withGradeLetter($grades[$id]),
        ], 200);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $grades = $this->getGrades();
        if (! isset($grades[$id])) {
            return response()->json(['message' => 'Grade not found.'], 404);
        }

        $validator = Validator::make($request->all(), $this->rules());
        if ($validator->fails()) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $grades[$id] = [
            'id'           => $id,
            'student_name' => $request->input('student_name'),
            'subject'      => $request->input('subject'),
            'score'        => (int) $request->input('score'),
        ];

        $this->saveGrades($grades);

        return response()->json([
            'message' => 'Grade updated successfully.',
            'data'    => $this->withGradeLetter($grades[$id]),
        ], 200);
    }

    private function rules(): array
    {
        return [
            'student_name' => ['required', 'string', 'min:2', 'max:100'],
            'subject'      => ['required', 'string', 'min:2', 'max:100'],
            'score'        => ['required', 'integer', 'min:0', 'max:100'],
        ];
    }

    private function withGradeLetter(array $grade): array
    {
        $grade['grade_letter'] = match (true) {
            $grade['score'] >= 90 => 'A',
            $grade['score'] >= 80 => 'B',
            $grade['score'] >= 70 => 'C',
            $grade['score'] >= 60 => 'D',
            default               => 'F',
        };
        return $grade;
    }
}
