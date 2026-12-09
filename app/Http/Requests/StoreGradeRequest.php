<?php

namespace App\Http\Requests;

use App\Models\Student;
use App\Models\Teaching;
use App\Support\CurrentSchool;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGradeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    } // tiesības pārbauda kontrolieris/policy

    public function rules(): array
    {
        // Rule::exists neizmanto Eloquent scope, tāpēc skolu norādām tieši
        $school = fn ($q) => $q->where('school_id', CurrentSchool::id());

        return [
            'uuid' => ['required', 'uuid'],
            'student_id' => ['required', Rule::exists('students', 'id')->where($school)->whereNull('deleted_at')],
            'teaching_id' => ['required', Rule::exists('teachings', 'id')->where($school)],
            'value' => ['required', 'integer', 'between:1,10'],
            'type' => ['required', Rule::in(['current', 'test', 'exam', 'final'])],
            'graded_on' => ['required', 'date', 'before_or_equal:today'],
            'comment' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        // skolēnam jāpieder tai pašai klasei, kurā notiek šis mācību uzdevums
        return [function ($v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $teaching = Teaching::find($this->teaching_id);
            $student = Student::find($this->student_id);
            if ($teaching->school_class_id !== $student->school_class_id) {
                $v->errors()->add('student_id', 'Skolēns nepieder šai klasei.');
            }
        }];
    }
}
