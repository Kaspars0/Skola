<?php

// Unikalitāte jāpārbauda katras skolas ietvaros, nevis globāli.
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_classes', function (Blueprint $t) {
            $t->unique(['school_id', 'name', 'academic_year'], 'school_classes_school_name_year_unique');
            $t->dropUnique('school_classes_name_academic_year_unique');
        });
        Schema::table('subjects', function (Blueprint $t) {
            $t->unique(['school_id', 'name'], 'subjects_school_name_unique');
            $t->dropUnique('subjects_name_unique');
        });
    }

    public function down(): void
    {
        Schema::table('school_classes', function (Blueprint $t) {
            $t->unique(['name', 'academic_year']);
            $t->dropUnique('school_classes_school_name_year_unique');
        });
        Schema::table('subjects', function (Blueprint $t) {
            $t->unique('name');
            $t->dropUnique('subjects_school_name_unique');
        });
    }
};
