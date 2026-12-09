<?php

namespace App\Models\Scopes;

use App\Support\CurrentSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class SchoolScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (CurrentSchool::bypassing()) {
            return;
        }
        $id = CurrentSchool::id();
        // nav skolas konteksta => neatgriežam neko (drošais noklusējums)
        $id === null
            ? $builder->whereRaw('1 = 0')
            : $builder->where($model->getTable().'.school_id', $id);
    }
}
