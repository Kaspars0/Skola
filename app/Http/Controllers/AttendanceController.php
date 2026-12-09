<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Models\School;
use App\Support\CurrentSchool;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'lesson_id' => ['nullable', 'integer', 'min:1'],
            'date' => ['nullable', 'date', 'before_or_equal:today'],
        ]);
        $user = $request->user();
        $isSuperadmin = $user->isSuperadmin();
        $schools = $isSuperadmin ? School::query()->orderBy('name')->get() : collect();
        $selectedSchoolId = CurrentSchool::id();
        $requiresSchoolSelection = $isSuperadmin && $selectedSchoolId === null;
        $lessons = $requiresSchoolSelection
            ? collect()
            : Lesson::query()
                ->with(['teaching.schoolClass', 'teaching.subject'])
                ->when(
                    $user->isTeacher(),
                    fn (Builder $query) => $query->whereHas(
                        'teaching',
                        fn (Builder $teachingQuery) => $teachingQuery->where('teacher_id', $user->id),
                    ),
                )
                ->orderBy('weekday')
                ->orderBy('lesson_no')
                ->get();

        $lesson = isset($filters['lesson_id'])
            ? $lessons->firstWhere('id', (int) $filters['lesson_id'])
            : null;

        abort_if(isset($filters['lesson_id']) && $lesson === null, 404);

        $date = $filters['date'] ?? today()->toDateString();
        $students = $lesson
            ? $lesson->teaching->schoolClass->students()
                ->with(['absences' => fn (HasMany $query) => $query
                    ->where('lesson_id', $lesson->id)
                    ->whereDate('date', $date)])
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get()
            : collect();

        return view('attendance.index', compact(
            'date',
            'isSuperadmin',
            'lesson',
            'lessons',
            'requiresSchoolSelection',
            'schools',
            'selectedSchoolId',
            'students',
        ));
    }
}
