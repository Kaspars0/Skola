<?php

// 1. SOLIS: sākotnējā (vienas skolas) shēma. Ja tabulas jums jau ir, šo failu izlaidiet
// un pielāgojiet tabulu/kolonnu nosaukumus 2. soļa migrācijā.
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            // superadmin | admin | teacher | student
            $t->string('role', 20)->default('student')->after('email')->index();
        });

        Schema::create('school_classes', function (Blueprint $t) {
            $t->id();
            $t->string('name', 20);               // piem. 7.b
            $t->unsignedTinyInteger('grade_level');
            $t->string('academic_year', 9);       // 2026/2027
            $t->timestamps();
            $t->unique(['name', 'academic_year']);
        });

        Schema::create('students', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('school_class_id')->constrained()->restrictOnDelete();
            $t->string('first_name', 80);
            $t->string('last_name', 80);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('subjects', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->timestamps();
            $t->unique('name');
        });

        // Kurš skolotājs kādā klasē māca kādu priekšmetu
        Schema::create('teachings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_class_id')->constrained()->restrictOnDelete();
            $t->foreignId('subject_id')->constrained()->restrictOnDelete();
            $t->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->unique(['school_class_id', 'subject_id', 'teacher_id']);
        });

        Schema::create('lessons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teaching_id')->constrained()->restrictOnDelete();
            $t->unsignedTinyInteger('weekday');   // 1-5
            $t->unsignedTinyInteger('lesson_no'); // 1-9
            $t->string('room', 20)->nullable();
            $t->timestamps();
            $t->unique(['teaching_id', 'weekday', 'lesson_no']);
        });

        Schema::create('grades', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();           // pret dublēšanos (atkārtots POST / dubultklikšķis)
            $t->foreignId('student_id')->constrained()->restrictOnDelete();
            $t->foreignId('teaching_id')->constrained()->restrictOnDelete();
            $t->unsignedTinyInteger('value');     // 1-10
            $t->string('type', 20)->default('current'); // current|test|exam|final
            $t->date('graded_on');
            $t->string('comment', 255)->nullable();
            $t->unsignedInteger('version')->default(1); // optimistiskā bloķēšana
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->softDeletes();                    // dzēšana nenozīmē datu pazušanu
        });

        Schema::create('absences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('student_id')->constrained()->restrictOnDelete();
            $t->foreignId('lesson_id')->constrained()->restrictOnDelete();
            $t->date('date');
            $t->string('type', 20)->default('unexcused'); // unexcused|excused|sick
            $t->string('reason', 255)->nullable();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['student_id', 'lesson_id', 'date']); // viens kavējums vienai stundai
        });
    }

    public function down(): void
    {
        foreach (['absences', 'grades', 'lessons', 'teachings', 'subjects', 'students', 'school_classes'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('role'));
    }
};
