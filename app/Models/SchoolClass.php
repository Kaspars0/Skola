<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class SchoolClass extends Model
{
    use BelongsToSchool;

    protected $fillable = ['name', 'grade_level', 'academic_year'];

    public function students()
    {
        return $this->hasMany(Student::class);
    }
}
