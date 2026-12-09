<?php

namespace Database\Seeders;

use App\Models\Absence;
use App\Models\Grade;
use App\Models\Lesson;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teaching;
use App\Models\User;
use App\Support\CurrentSchool;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    private const PASSWORD = 'password';

    private const SUBJECTS = [
        'Matemātika',
        'Latviešu valoda',
        'Angļu valoda',
        'Dabaszinības',
    ];

    private const FIRST_NAMES = [
        'Anna', 'Jānis', 'Marta', 'Rihards', 'Elīna', 'Roberts', 'Līga', 'Emīls',
        'Paula', 'Kārlis', 'Zane', 'Markuss', 'Ieva', 'Toms', 'Laura', 'Artūrs',
    ];

    private const LAST_NAMES = [
        'Kalniņa', 'Bērziņš', 'Ozola', 'Liepiņš', 'Vītola', 'Zariņš', 'Egle', 'Krūmiņš',
        'Andersone', 'Jansons', 'Lapiņa', 'Strautiņš', 'Balode', 'Daugulis', 'Siliņa', 'Vilks',
    ];

    public function run(): void
    {
        $superadmin = User::firstOrNew(['email' => 'super@skola.test']);
        $superadmin->fill([
            'name' => 'Skolas superadministrators',
            'password' => self::PASSWORD,
        ]);
        $superadmin->role = User::SUPERADMIN;
        $superadmin->school_id = null;
        $superadmin->save();

        foreach (['a' => 'Rīgas 1. vidusskola', 'b' => 'Jelgavas pamatskola'] as $code => $schoolName) {
            $school = School::firstOrCreate(
                ['code' => $code],
                ['name' => $schoolName],
            );
            $school->update(['name' => $schoolName]);

            CurrentSchool::runAs($school->id, function () use ($school, $code): void {
                $this->makeUser("admin-{$code}@skola.test", "Administrators {$code}", User::ADMIN, $school->id);
                $teachers = [
                    $this->makeUser("teacher-{$code}@skola.test", "Skolotājs {$code} 1", User::TEACHER, $school->id),
                    $this->makeUser("teacher-{$code}-2@skola.test", "Skolotājs {$code} 2", User::TEACHER, $school->id),
                ];

                $classes = [
                    SchoolClass::firstOrCreate(
                        ['name' => '7.a', 'academic_year' => '2026/2027'],
                        ['grade_level' => 7],
                    ),
                    SchoolClass::firstOrCreate(
                        ['name' => '8.a', 'academic_year' => '2026/2027'],
                        ['grade_level' => 8],
                    ),
                ];

                $subjects = collect(self::SUBJECTS)->map(
                    fn (string $name): Subject => Subject::firstOrCreate(['name' => $name]),
                );

                $students = collect();
                $teachings = collect();

                foreach ($classes as $classIndex => $class) {
                    foreach (range(0, 7) as $studentIndex) {
                        $sequence = $classIndex * 8 + $studentIndex;
                        $firstName = self::FIRST_NAMES[$sequence % count(self::FIRST_NAMES)];
                        $lastName = self::LAST_NAMES[$sequence % count(self::LAST_NAMES)];
                        $studentUser = $this->makeUser(
                            "student-{$code}-".($classIndex + 7).'-'.str_pad((string) ($studentIndex + 1), 2, '0', STR_PAD_LEFT).'@skola.test',
                            "{$firstName} {$lastName}",
                            User::STUDENT,
                            $school->id,
                        );

                        $students->push(Student::firstOrCreate(
                            ['user_id' => $studentUser->id],
                            [
                                'school_class_id' => $class->id,
                                'first_name' => $firstName,
                                'last_name' => $lastName,
                            ],
                        ));
                    }

                    foreach ($subjects as $subjectIndex => $subject) {
                        $teacher = $teachers[($classIndex + $subjectIndex) % count($teachers)];
                        $teaching = Teaching::firstOrCreate([
                            'school_class_id' => $class->id,
                            'subject_id' => $subject->id,
                            'teacher_id' => $teacher->id,
                        ]);
                        $teachings->push($teaching);

                        foreach ([0, 1] as $lessonIndex) {
                            Lesson::firstOrCreate([
                                'teaching_id' => $teaching->id,
                                'weekday' => (($classIndex + $subjectIndex + ($lessonIndex * 2)) % 5) + 1,
                                'lesson_no' => $subjectIndex + 1 + ($lessonIndex * 4),
                            ], [
                                'room' => (string) (101 + $classIndex * 10 + $subjectIndex),
                            ]);
                        }

                        foreach ($students->where('school_class_id', $class->id) as $studentIndex => $student) {
                            foreach ([0, 1, 2] as $gradeIndex) {
                                $gradedOn = now()->startOfWeek()->subWeeks($gradeIndex)->toDateString();
                                $value = 5 + (($student->id + $subjectIndex + $gradeIndex) % 6);

                                $gradeExists = Grade::query()
                                    ->where('student_id', $student->id)
                                    ->where('teaching_id', $teaching->id)
                                    ->whereDate('graded_on', $gradedOn)
                                    ->exists();

                                if (! $gradeExists) {
                                    Grade::create([
                                        'uuid' => (string) Str::uuid(),
                                        'student_id' => $student->id,
                                        'teaching_id' => $teaching->id,
                                        'graded_on' => $gradedOn,
                                        'value' => $value,
                                        'type' => $gradeIndex === 0 ? 'test' : 'current',
                                        'created_by' => $teacher->id,
                                        'comment' => $gradeIndex === 0 ? 'Demonstrācijas vērtējums' : null,
                                    ]);
                                }
                            }
                        }
                    }
                }

                foreach ($classes as $class) {
                    $classStudents = $students->where('school_class_id', $class->id)->values();
                    $classLessons = Lesson::query()
                        ->whereHas('teaching', fn ($query) => $query->where('school_class_id', $class->id))
                        ->orderBy('lesson_no')
                        ->get();

                    foreach ($classStudents->take(3) as $studentIndex => $student) {
                        $lesson = $classLessons[$studentIndex];
                        $teacher = $teachers[0];
                        $absenceDate = now()->startOfWeek()->subDays(7 + $studentIndex);

                        $absenceExists = Absence::query()
                            ->where('student_id', $student->id)
                            ->where('lesson_id', $lesson->id)
                            ->whereDate('date', $absenceDate->toDateString())
                            ->exists();

                        if (! $absenceExists) {
                            Absence::create([
                                'student_id' => $student->id,
                                'lesson_id' => $lesson->id,
                                'date' => $absenceDate->toDateString(),
                                'type' => $studentIndex === 0 ? 'sick' : 'unexcused',
                                'reason' => $studentIndex === 0 ? 'Saslimšana' : null,
                                'created_by' => $teacher->id,
                            ]);
                        }
                    }
                }
            });
        }
    }

    private function makeUser(string $email, string $name, string $role, int $schoolId): User
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->fill([
            'name' => $name,
            'password' => self::PASSWORD,
        ]);
        $user->role = $role;
        $user->school_id = $schoolId;
        $user->save();

        return $user;
    }
}
