<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    use BelongsToSchool;

    protected $fillable = ['teaching_id', 'weekday', 'lesson_no', 'room'];

    public function teaching()
    {
        return $this->belongsTo(Teaching::class);
    }
}
