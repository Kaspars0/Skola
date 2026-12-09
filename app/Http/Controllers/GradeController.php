<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGradeRequest;
use App\Models\Grade;
use App\Models\Teaching;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class GradeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isStudent()) {
            $grades = Grade::with('teaching.subject')
                ->whereHas('student', fn ($q) => $q->where('user_id', $user->id))
                ->latest('graded_on')->get();

            return view('grades.student', compact('grades'));
        }

        $teachings = Teaching::with(['schoolClass', 'subject'])
            ->when($user->isTeacher(), fn ($q) => $q->where('teacher_id', $user->id))
            ->get();

        $teaching = $request->filled('teaching') ? $teachings->firstWhere('id', (int) $request->teaching) : null;
        $students = $teaching
            ? $teaching->schoolClass->students()->with(['grades' => fn ($q) => $q->where('teaching_id', $teaching->id)->orderBy('graded_on')])
                ->orderBy('last_name')->get()
            : collect();

        return view('grades.index', compact('teachings', 'teaching', 'students'));
    }

    public function store(StoreGradeRequest $request)
    {
        $data = $request->validated();
        Gate::authorize('create', [Grade::class, Teaching::findOrFail($data['teaching_id'])]);

        try {
            // uuid dod idempotenci: dubultklikšķis / atkārtots pieprasījums neizveido otru atzīmi
            $grade = Grade::firstOrCreate(
                ['uuid' => $data['uuid']],
                $data + ['created_by' => $request->user()->id]
            );
        } catch (UniqueConstraintViolationException) {
            $grade = Grade::where('uuid', $data['uuid'])->firstOrFail(); // sacensība starp diviem pieprasījumiem
        }

        return $request->wantsJson()
            ? response()->json($grade, $grade->wasRecentlyCreated ? 201 : 200)
            : back()->with('status', 'Atzīme saglabāta.');
    }

    /** Optimistiskā bloķēšana: ja kāds cits starplaikā laboja, atgriež 409. */
    public function update(Request $request, Grade $grade)
    {
        Gate::authorize('update', $grade);
        $data = $request->validate([
            'value' => ['required', 'integer', 'between:1,10'],
            'comment' => ['nullable', 'string', 'max:255'],
            'version' => ['required', 'integer'],
        ]);

        $updated = DB::table('grades')
            ->where('id', $grade->id)->where('school_id', $grade->school_id)->where('version', $data['version'])
            ->update([
                'value' => $data['value'], 'comment' => $data['comment'] ?? null,
                'version' => DB::raw('version + 1'), 'updated_at' => now(),
            ]);

        abort_if($updated === 0, 409, 'Atzīme jau ir mainīta. Pārlādējiet lapu.');

        return $request->wantsJson() ? $grade->fresh() : back()->with('status', 'Atzīme atjaunota.');
    }

    public function destroy(Grade $grade)
    {
        Gate::authorize('delete', $grade);
        $grade->delete(); // soft delete – vēsture saglabājas

        return back()->with('status', 'Atzīme dzēsta.');
    }
}
