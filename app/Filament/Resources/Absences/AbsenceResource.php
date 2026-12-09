<?php

namespace App\Filament\Resources\Absences;

use App\Filament\Resources\Absences\Pages\ManageAbsences;
use App\Filament\Support\SchoolScopedResource;
use App\Models\Absence;
use App\Models\Lesson;
use App\Models\Student;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AbsenceResource extends SchoolScopedResource
{
    protected static ?string $model = Absence::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Kavējumi';

    protected static string|\UnitEnum|null $navigationGroup = 'Skolas dati';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                static::schoolSelector(),
                Select::make('student_id')
                    ->label('Skolēns')
                    ->relationship(
                        name: 'student',
                        titleAttribute: 'last_name',
                        modifyQueryUsing: fn ($query, Get $get) => $query->where('school_id', static::selectedSchoolId($get)),
                    )
                    ->getOptionLabelFromRecordUsing(fn (Student $record): string => "{$record->last_name} {$record->first_name}")
                    ->searchable(['first_name', 'last_name'])
                    ->preload()
                    ->required(),
                Select::make('lesson_id')
                    ->label('Stunda')
                    ->relationship(
                        name: 'lesson',
                        titleAttribute: 'lesson_no',
                        modifyQueryUsing: fn ($query, Get $get) => $query->where('school_id', static::selectedSchoolId($get)),
                    )
                    ->getOptionLabelFromRecordUsing(fn (Lesson $record): string => "{$record->teaching->schoolClass->name} · {$record->teaching->subject->name} · {$record->lesson_no}. stunda")
                    ->searchable()
                    ->preload()
                    ->required(),
                DatePicker::make('date')->label('Datums')->required()->default(now()),
                Select::make('type')->label('Veids')->options([
                    'unexcused' => 'Neattaisnots',
                    'excused' => 'Attaisnots',
                    'sick' => 'Slimība',
                ])->required(),
                TextInput::make('reason')->label('Piezīme')->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.last_name')->label('Skolēns')->formatStateUsing(fn ($state, Absence $record): string => "{$record->student->last_name} {$record->student->first_name}")->searchable(),
                TextColumn::make('lesson.teaching.subject.name')->label('Priekšmets'),
                TextColumn::make('date')->label('Datums')->date('d.m.Y')->sortable(),
                TextColumn::make('type')->label('Veids')->badge(),
                TextColumn::make('reason')->label('Piezīme')->placeholder('—'),
            ])
            ->recordActions([
                static::editAction(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAbsences::route('/'),
        ];
    }
}
