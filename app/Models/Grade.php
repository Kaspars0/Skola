<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Grade extends Model
{
    use BelongsToSchool, SoftDeletes;

    protected $fillable = ['uuid', 'student_id', 'teaching_id', 'value', 'type', 'graded_on', 'comment', 'created_by'];

    protected $casts = ['graded_on' => 'date', 'value' => 'integer', 'version' => 'integer'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function teaching()
    {
        return $this->belongsTo(Teaching::class);
    }
}
