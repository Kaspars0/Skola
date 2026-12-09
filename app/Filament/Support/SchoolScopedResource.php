<?php

namespace App\Filament\Support;

use App\Models\Absence;
use App\Models\Grade;
use App\Models\Lesson;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teaching;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

abstract class SchoolScopedResource extends Resource
{
    public static function canViewAny(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canManageRecord($record);
    }

    public static function canDelete(Model $record): bool
    {
        return static::canManageRecord($record);
    }

    public static function canDeleteAny(): bool
    {
        return static::canViewAny();
    }

    public static function schoolSelector(): Select
    {
        return Select::make('school_id')
            ->label('Skola')
            ->options(fn (): array => School::query()->orderBy('name')->pluck('name', 'id')->all())
            ->searchable()
            ->required()
            ->live()
            ->disabled(fn (string $operation): bool => $operation !== 'create')
            ->dehydrated()
            ->visible(fn (): bool => auth()->user()->isSuperadmin());
    }

    public static function schoolRelation(
        string $relationship,
        string $titleAttribute = 'name',
        ?string $statePath = null,
    ): Select {
        return Select::make($statePath ?? Str::snake($relationship).'_id')
            ->relationship(
                name: $relationship,
                titleAttribute: $titleAttribute,
                modifyQueryUsing: fn (Builder $query, Get $get): Builder => $query->where('school_id', static::selectedSchoolId($get)),
            )
            ->searchable()
            ->preload()
            ->required();
    }

    public static function selectedSchoolId(Get $get): int
    {
        return (int) ($get('school_id') ?: auth()->user()->school_id);
    }

    public static function editAction(): EditAction
    {
        return EditAction::make()->using(function (Model $record, array $data): Model {
            static::assertSchoolReferences($data, (int) $record->school_id);
            $record->fill($data);
            if ($record instanceof Grade) {
                $record->version++;
            }
            $record->save();

            return $record;
        });
    }

    public static function assertSchoolReferences(array $data, int $schoolId): void
    {
        $references = match (static::$model) {
            Student::class => [
                'school_class_id' => [SchoolClass::class, []],
                'user_id' => [User::class, ['role' => User::STUDENT]],
            ],
            Teaching::class => [
                'school_class_id' => [SchoolClass::class, []],
                'subject_id' => [Subject::class, []],
                'teacher_id' => [User::class, ['role' => User::TEACHER]],
            ],
            Lesson::class => [
                'teaching_id' => [Teaching::class, []],
            ],
            Grade::class => [
                'student_id' => [Student::class, []],
                'teaching_id' => [Teaching::class, []],
            ],
            Absence::class => [
                'student_id' => [Student::class, []],
                'lesson_id' => [Lesson::class, []],
            ],
            default => [],
        };

        foreach ($references as $field => [$modelClass, $conditions]) {
            if (blank($data[$field] ?? null)) {
                continue;
            }

            $query = $modelClass::query()
                ->where('school_id', $schoolId)
                ->whereKey($data[$field]);

            foreach ($conditions as $column => $value) {
                $query->where($column, $value);
            }

            if (! $query->exists()) {
                throw ValidationException::withMessages([
                    $field => 'Izvēlieties ierakstu no tās pašas skolas.',
                ]);
            }
        }

        if (static::$model === Grade::class && filled($data['student_id'] ?? null) && filled($data['teaching_id'] ?? null)) {
            $studentClassId = Student::query()
                ->where('school_id', $schoolId)
                ->whereKey($data['student_id'])
                ->value('school_class_id');
            $teachingClassId = Teaching::query()
                ->where('school_id', $schoolId)
                ->whereKey($data['teaching_id'])
                ->value('school_class_id');

            if ((int) $studentClassId !== (int) $teachingClassId) {
                throw ValidationException::withMessages([
                    'student_id' => 'Skolēnam un mācību grupai jābūt vienā klasē.',
                ]);
            }
        }

        if (static::$model === Absence::class && filled($data['student_id'] ?? null) && filled($data['lesson_id'] ?? null)) {
            $studentClassId = Student::query()
                ->where('school_id', $schoolId)
                ->whereKey($data['student_id'])
                ->value('school_class_id');
            $teachingId = Lesson::query()
                ->where('school_id', $schoolId)
                ->whereKey($data['lesson_id'])
                ->value('teaching_id');
            $lessonClassId = Teaching::query()
                ->where('school_id', $schoolId)
                ->whereKey($teachingId)
                ->value('school_class_id');

            if ((int) $studentClassId !== (int) $lessonClassId) {
                throw ValidationException::withMessages([
                    'student_id' => 'Skolēnam un stundai jābūt vienā klasē.',
                ]);
            }
        }
    }

    private static function canManageRecord(Model $record): bool
    {
        $user = auth()->user();

        return $user?->isAdmin()
            && ($user->isSuperadmin() || (int) $record->school_id === (int) $user->school_id);
    }
}
