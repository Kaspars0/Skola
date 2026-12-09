<?php

// 2. SOLIS: vairāku skolu modelis. Visi esošie dati tiek piesaistīti pirmajai skolai,
// atzīmes un kavējumi netiek dzēsti vai pārrakstīti. PIRMS palaišanas izveidojiet DB dublējumu!
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = ['school_classes', 'students', 'subjects', 'teachings', 'lessons', 'grades', 'absences'];

    public function up(): void
    {
        Schema::create('schools', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('code', 30)->unique();
            $t->timestamps();
        });

        $before = $this->counts();
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Pirmā skola', 'code' => 'school-1',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        foreach ($this->tables as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->unsignedBigInteger('school_id')->nullable()->after('id'));
            DB::table($table)->update(['school_id' => $schoolId]);
            Schema::table($table, fn (Blueprint $t) => $t->unsignedBigInteger('school_id')->nullable(false)->change());
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->foreign('school_id')->references('id')->on('schools')->restrictOnDelete();
                $t->index(['school_id', 'id'], "{$table}_school_id_id_idx");
            });
        }

        // superadmin paliek bez skolas, pārējie lietotāji -> pirmā skola
        Schema::table('users', fn (Blueprint $t) => $t->unsignedBigInteger('school_id')->nullable()->after('id'));
        DB::table('users')->where('role', '!=', 'superadmin')->update(['school_id' => $schoolId]);
        Schema::table('users', fn (Blueprint $t) => $t->foreign('school_id')->references('id')->on('schools')->restrictOnDelete());

        Schema::table('grades', fn (Blueprint $t) => [
            $t->index(['school_id', 'teaching_id', 'graded_on']),
            $t->index(['school_id', 'student_id']),
        ]);
        Schema::table('absences', fn (Blueprint $t) => [
            $t->index(['school_id', 'date']),
            $t->index(['school_id', 'student_id']),
        ]);
        Schema::table('lessons', fn (Blueprint $t) => $t->index(['school_id', 'weekday', 'lesson_no']));

        // Drošības pārbaude: ja kāds ieraksts pazudis, migrācija tiek pārtraukta
        if ($before !== $this->counts()) {
            throw new RuntimeException('Ierakstu skaits pēc migrācijas atšķiras! Atjaunojiet dublējumu.');
        }
    }

    public function down(): void
    {
        Schema::table('grades', fn (Blueprint $t) => [
            $t->dropIndex(['school_id', 'teaching_id', 'graded_on']),
            $t->dropIndex(['school_id', 'student_id']),
        ]);
        Schema::table('absences', fn (Blueprint $t) => [
            $t->dropIndex(['school_id', 'date']),
            $t->dropIndex(['school_id', 'student_id']),
        ]);
        Schema::table('lessons', fn (Blueprint $t) => $t->dropIndex(['school_id', 'weekday', 'lesson_no']));

        Schema::table('users', function (Blueprint $t) {
            $t->dropForeign(['school_id']);
            $t->dropColumn('school_id');
        });
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->dropIndex("{$table}_school_id_id_idx");
                $t->dropForeign(['school_id']);
                $t->dropColumn('school_id');
            });
        }
        Schema::dropIfExists('schools');
    }

    private function counts(): array
    {
        return collect($this->tables)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();
    }
};
