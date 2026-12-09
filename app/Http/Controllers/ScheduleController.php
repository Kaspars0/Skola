<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $lessons = Lesson::with(['teaching.subject', 'teaching.schoolClass', 'teaching.teacher'])
            ->when($user->isTeacher(), fn ($q) => $q->whereHas('teaching', fn ($t) => $t->where('teacher_id', $user->id)))
            ->when($user->isStudent(), fn ($q) => $q->whereHas('teaching', fn ($t) => $t->where('school_class_id', optional($user->student)->school_class_id)))
            ->orderBy('weekday')->orderBy('lesson_no')->get()->groupBy('weekday');

        return view('schedule.index', compact('lessons'));
    }
}
