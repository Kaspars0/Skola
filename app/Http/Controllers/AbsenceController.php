<?php

namespace App\Http\Controllers;

use App\Models\Absence;
use App\Models\Lesson;
use App\Models\Student;
use App\Support\CurrentSchool;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AbsenceController extends Controller
{
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', Rule::exists('students', 'id')->where('school_id', CurrentSchool::id())],
            'lesson_id' => ['required', Rule::exists('lessons', 'id')->where('school_id', CurrentSchool::id())],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'type' => ['required', Rule::in(['unexcused', 'excused', 'sick'])],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $lesson = Lesson::with('teaching')->findOrFail($data['lesson_id']);
        $user = $request->user();
        abort_unless($user->isAdmin() || $lesson->teaching->teacher_id === $user->id, 403);
        abort_unless(Student::findOrFail($data['student_id'])->school_class_id === $lesson->teaching->school_class_id, 422, 'Skolēns nepieder šai klasei.');

        $absenceQuery = Absence::withTrashed()
            ->where('student_id', $data['student_id'])
            ->where('lesson_id', $data['lesson_id'])
            ->whereDate('date', $data['date']);
        $absence = $absenceQuery->first() ?? new Absence;
        $absence->fill($data + ['created_by' => $user->id]);
        $absence->deleted_at = null;
        try {
            $absence->save();
        } catch (UniqueConstraintViolationException) {
            $absence = Absence::withTrashed()
                ->where('student_id', $data['student_id'])
                ->where('lesson_id', $data['lesson_id'])
                ->whereDate('date', $data['date'])
                ->firstOrFail();
            $absence->fill($data + ['created_by' => $user->id]);
            $absence->deleted_at = null;
            $absence->save();
        }

        return $request->wantsJson() ? response()->json($absence, 201) : back()->with('status', 'Kavējums saglabāts.');
    }

    public function destroy(Request $request, Absence $absence): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $absence->lesson->teaching->teacher_id === $user->id, 403);
        $absence->delete();

        return back()->with('status', 'Skolēns atzīmēts kā klātesošs.');
    }
}
