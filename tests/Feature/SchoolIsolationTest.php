<?php

namespace Tests\Feature;

use App\Models\Absence;
use App\Models\Grade;
use App\Models\Lesson;
use App\Models\School;
use App\Models\Student;
use App\Models\Teaching;
use App\Models\User;
use App\Support\CurrentSchool;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SchoolIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_teacher_sees_only_own_school_data(): void
    {
        $a = User::where('email', 'teacher-a@skola.test')->first();
        $this->actingAs($a);
        $this->assertGreaterThanOrEqual(16, Student::count());
        $this->assertSame(8, Teaching::count());
    }

    public function test_cannot_grade_student_from_other_school(): void
    {
        $a = User::where('email', 'teacher-a@skola.test')->first();
        $foreign = CurrentSchool::withoutScope(fn () => Student::where('school_id', '!=', $a->school_id)->first());
        $teaching = CurrentSchool::runAs($a->school_id, fn () => Teaching::first());

        $this->actingAs($a)->post('/grades', [
            'uuid' => (string) Str::uuid(), 'student_id' => $foreign->id, 'teaching_id' => $teaching->id,
            'value' => 8, 'type' => 'current', 'graded_on' => now()->toDateString(),
        ])->assertSessionHasErrors('student_id');
    }

    public function test_duplicate_post_creates_single_grade(): void
    {
        $a = User::where('email', 'teacher-a@skola.test')->first();
        $this->actingAs($a);
        $student = Student::first();
        $teaching = Teaching::first();
        $payload = ['uuid' => (string) Str::uuid(), 'student_id' => $student->id, 'teaching_id' => $teaching->id,
            'value' => 9, 'type' => 'current', 'graded_on' => now()->toDateString()];
        $initialCount = Grade::count();

        $this->post('/grades', $payload);
        $this->post('/grades', $payload);
        $this->assertSame($initialCount + 1, Grade::count());
    }

    public function test_stale_update_returns_409(): void
    {
        $a = User::where('email', 'teacher-a@skola.test')->first();
        $this->actingAs($a);
        $g = Grade::create(['uuid' => (string) Str::uuid(), 'student_id' => Student::first()->id, 'teaching_id' => Teaching::first()->id,
            'value' => 5, 'type' => 'current', 'graded_on' => now(), 'created_by' => $a->id]);

        $this->put("/grades/{$g->id}", ['value' => 6, 'version' => 1])->assertRedirect();
        $this->put("/grades/{$g->id}", ['value' => 7, 'version' => 1])->assertStatus(409);
    }

    public function test_only_school_admins_can_open_the_filament_panel(): void
    {
        $teacher = User::where('email', 'teacher-a@skola.test')->first();
        $this->actingAs($teacher)->get('/admin')->assertForbidden();

        $admin = User::where('email', 'admin-a@skola.test')->first();
        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_school_admin_can_open_scoped_filament_resources(): void
    {
        $admin = User::where('email', 'admin-a@skola.test')->first();
        $this->actingAs($admin);

        foreach ([
            '/admin/users',
            '/admin/school-classes',
            '/admin/students',
            '/admin/subjects',
            '/admin/teachings',
            '/admin/lessons',
            '/admin/grades',
            '/admin/absences',
        ] as $path) {
            $this->get($path)->assertOk();
        }

        $this->get('/admin/users')
            ->assertSee('teacher-a@skola.test')
            ->assertDontSee('teacher-b@skola.test');
    }

    public function test_demo_seeder_is_repeatable(): void
    {
        $counts = CurrentSchool::withoutScope(fn (): array => [
            Student::count(),
            Teaching::count(),
            Grade::count(),
            Absence::count(),
        ]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($counts, CurrentSchool::withoutScope(fn (): array => [
            Student::count(),
            Teaching::count(),
            Grade::count(),
            Absence::count(),
        ]));
    }

    public function test_teacher_can_mark_a_student_absent_and_then_present(): void
    {
        $teacher = User::where('email', 'teacher-a@skola.test')->firstOrFail();
        $this->actingAs($teacher);
        $teaching = Teaching::where('teacher_id', $teacher->id)->firstOrFail();
        $lesson = $teaching->lessons()->firstOrFail();
        $student = $teaching->schoolClass->students()->firstOrFail();
        $date = today()->toDateString();

        $this->post('/absences', [
            'student_id' => $student->id,
            'lesson_id' => $lesson->id,
            'date' => $date,
            'type' => 'unexcused',
        ])->assertRedirect();

        $absence = Absence::query()
            ->where('student_id', $student->id)
            ->where('lesson_id', $lesson->id)
            ->whereDate('date', $date)
            ->firstOrFail();
        $this->assertDatabaseHas('absences', [
            'id' => $absence->id,
            'type' => 'unexcused',
            'deleted_at' => null,
        ]);

        $this->delete("/absences/{$absence->id}")
            ->assertRedirect()
            ->assertSessionHas('status', 'Skolēns atzīmēts kā klātesošs.');
        $this->assertSoftDeleted($absence);

        $this->post('/absences', [
            'student_id' => $student->id,
            'lesson_id' => $lesson->id,
            'date' => $date,
            'type' => 'unexcused',
        ])->assertRedirect();
        $this->assertNotSoftDeleted($absence);
    }

    public function test_teacher_can_open_attendance_for_an_assigned_lesson(): void
    {
        $teacher = User::where('email', 'teacher-a@skola.test')->firstOrFail();
        $this->actingAs($teacher);
        $lesson = Lesson::whereHas('teaching', fn ($query) => $query->where('teacher_id', $teacher->id))
            ->with('teaching.schoolClass')
            ->firstOrFail();
        $student = $lesson->teaching->schoolClass->students()->firstOrFail();

        $this->get(route('attendance.index', [
            'lesson_id' => $lesson->id,
            'date' => today()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Apmeklējums')
            ->assertSee($student->first_name);
    }

    public function test_teacher_cannot_open_another_teachers_attendance(): void
    {
        $teacher = User::where('email', 'teacher-a@skola.test')->firstOrFail();
        $this->actingAs($teacher);
        $lesson = Lesson::whereHas('teaching', fn ($query) => $query->where('teacher_id', '!=', $teacher->id))
            ->firstOrFail();

        $this->get(route('attendance.index', [
            'lesson_id' => $lesson->id,
            'date' => today()->toDateString(),
        ]))->assertNotFound();
    }

    public function test_teacher_cannot_open_attendance_from_another_school(): void
    {
        $teacher = User::where('email', 'teacher-a@skola.test')->firstOrFail();
        $this->actingAs($teacher);
        $foreignLesson = CurrentSchool::withoutScope(
            fn () => Lesson::where('school_id', '!=', $teacher->school_id)->firstOrFail(),
        );

        $this->get(route('attendance.index', [
            'lesson_id' => $foreignLesson->id,
            'date' => today()->toDateString(),
        ]))->assertNotFound();
    }

    public function test_teacher_cannot_mark_attendance_for_another_teachers_lesson(): void
    {
        $teacher = User::where('email', 'teacher-a@skola.test')->firstOrFail();
        $this->actingAs($teacher);
        $ownTeaching = Teaching::where('teacher_id', $teacher->id)->firstOrFail();
        $otherTeaching = Teaching::where('school_class_id', $ownTeaching->school_class_id)
            ->where('teacher_id', '!=', $teacher->id)
            ->firstOrFail();
        $lesson = $otherTeaching->lessons()->firstOrFail();
        $student = $ownTeaching->schoolClass->students()->firstOrFail();
        $date = today()->toDateString();

        $this->post('/absences', [
            'student_id' => $student->id,
            'lesson_id' => $lesson->id,
            'date' => $date,
            'type' => 'unexcused',
        ])->assertForbidden();

        $this->assertDatabaseMissing('absences', [
            'student_id' => $student->id,
            'lesson_id' => $lesson->id,
            'date' => $date,
        ]);
    }

    public function test_teacher_cannot_mark_absence_for_a_student_from_another_class(): void
    {
        $teacher = User::where('email', 'teacher-a@skola.test')->firstOrFail();
        $this->actingAs($teacher);
        $teaching = Teaching::where('teacher_id', $teacher->id)->firstOrFail();
        $lesson = $teaching->lessons()->firstOrFail();
        $student = Student::where('school_class_id', '!=', $teaching->school_class_id)->firstOrFail();
        $date = today()->toDateString();

        $this->post('/absences', [
            'student_id' => $student->id,
            'lesson_id' => $lesson->id,
            'date' => $date,
            'type' => 'unexcused',
        ])->assertStatus(422);

        $this->assertDatabaseMissing('absences', [
            'student_id' => $student->id,
            'lesson_id' => $lesson->id,
            'date' => $date,
        ]);
    }

    public function test_students_cannot_open_the_attendance_page(): void
    {
        $student = User::where('role', User::STUDENT)->firstOrFail();

        $this->actingAs($student)
            ->get(route('attendance.index'))
            ->assertForbidden();
    }

    public function test_superadmin_must_choose_a_school_before_opening_attendance(): void
    {
        $superadmin = User::where('email', 'super@skola.test')->firstOrFail();

        $this->actingAs($superadmin)
            ->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('Vispirms izvēlies skolu')
            ->assertDontSee('id="lesson_id"', false);
    }

    public function test_superadmin_can_manage_attendance_after_selecting_a_school(): void
    {
        $superadmin = User::where('email', 'super@skola.test')->firstOrFail();
        $school = School::where('code', 'a')->firstOrFail();
        $this->actingAs($superadmin);
        $foreignLesson = CurrentSchool::withoutScope(
            fn () => Lesson::where('school_id', '!=', $school->id)->firstOrFail(),
        );

        $response = $this->get(route('attendance.index', ['school' => $school->id]));
        $response->assertOk();
        $this->assertStringNotContainsString('value="'.$foreignLesson->id.'"', $response->getContent());

        $lesson = Lesson::with('teaching')->firstOrFail();
        $student = $lesson->teaching->schoolClass->students()->firstOrFail();
        $date = today()->toDateString();

        $this->post('/absences', [
            'student_id' => $student->id,
            'lesson_id' => $lesson->id,
            'date' => $date,
            'type' => 'unexcused',
        ])->assertRedirect();

        $absence = Absence::query()
            ->where('student_id', $student->id)
            ->where('lesson_id', $lesson->id)
            ->whereDate('date', $date)
            ->firstOrFail();

        $this->assertModelExists($absence);
        $this->assertSame($school->id, $absence->school_id);
        $this->assertNull($absence->deleted_at);
    }
}
