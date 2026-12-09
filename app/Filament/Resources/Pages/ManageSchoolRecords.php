<?php

namespace App\Filament\Resources\Pages;

use App\Models\Absence;
use App\Models\Grade;
use App\Models\School;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

abstract class ManageSchoolRecords extends ManageRecords
{
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->using(function (array $data): Model {
                $user = auth()->user();
                $schoolId = $user->isSuperadmin() ? (int) ($data['school_id'] ?? 0) : (int) $user->school_id;
                $resource = static::$resource;
                $modelClass = $resource::getModel();

                if (! $schoolId || ! School::query()->whereKey($schoolId)->exists()) {
                    throw ValidationException::withMessages([
                        'school_id' => 'Izvēlieties derīgu skolu.',
                    ]);
                }

                $resource::assertSchoolReferences($data, $schoolId);
                unset($data['school_id']);

                $record = new $modelClass;
                $record->fill($data);
                $record->setAttribute('school_id', $schoolId);

                if ($record instanceof Grade) {
                    $record->setAttribute('uuid', (string) Str::uuid());
                    $record->setAttribute('created_by', $user->id);
                } elseif ($record instanceof Absence) {
                    $record->setAttribute('created_by', $user->id);
                }

                $record->save();

                return $record;
            }),
        ];
    }
}
