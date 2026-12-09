<?php

namespace App\Models\Concerns;

use App\Models\School;
use App\Models\Scopes\SchoolScope;
use App\Support\CurrentSchool;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new SchoolScope);

        static::creating(function ($model) {
            $model->school_id ??= CurrentSchool::id();
            if (! $model->school_id) {
                throw new RuntimeException('Nav noteikta skola ierakstam '.static::class);
            }
        });

        // skolu nedrīkst mainīt pēc izveides
        static::updating(function ($model) {
            if ($model->isDirty('school_id')) {
                throw new RuntimeException('school_id nedrīkst mainīt.');
            }
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
