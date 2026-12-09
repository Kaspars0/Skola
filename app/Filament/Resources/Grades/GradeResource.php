<?php

namespace App\Filament\Resources\Grades;

use App\Filament\Resources\Grades\Pages\ManageGrades;
use App\Filament\Support\SchoolScopedResource;
use App\Models\Grade;
use App\Models\Student;
use App\Models\Teaching;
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

class GradeResource extends SchoolScopedResource
{
    protected static ?string $model = Grade::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Atzīmes';

    protected static string|\UnitEnum|null $navigationGroup = 'Skolas dati';

    protected static ?int $navigationSort = 6;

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
                Select::make('teaching_id')
                    ->label('Priekšmets un klase')
                    ->relationship(
                        name: 'teaching',
                        titleAttribute: 'id',
                        modifyQueryUsing: fn ($query, Get $get) => $query->where('school_id', static::selectedSchoolId($get)),
                    )
                    ->getOptionLabelFromRecordUsing(fn (Teaching $record): string => "{$record->schoolClass->name} · {$record->subject->name}")
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('value')->label('Atzīme')->numeric()->minValue(1)->maxValue(10)->required(),
                Select::make('type')->label('Veids')->options([
                    'current' => 'Ikdienas',
                    'test' => 'Pārbaudes darbs',
                    'exam' => 'Eksāmens',
                    'final' => 'Gada vērtējums',
                ])->required(),
                DatePicker::make('graded_on')->label('Datums')->required()->default(now()),
                TextInput::make('comment')->label('Komentārs')->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.last_name')->label('Skolēns')->formatStateUsing(fn ($state, Grade $record): string => "{$record->student->last_name} {$record->student->first_name}")->searchable(),
                TextColumn::make('teaching.subject.name')->label('Priekšmets')->searchable(),
                TextColumn::make('value')->label('Atzīme')->badge()->sortable(),
                TextColumn::make('type')->label('Veids'),
                TextColumn::make('graded_on')->label('Datums')->date('d.m.Y')->sortable(),
            ])
            ->recordActions([
                static::editAction(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGrades::route('/'),
        ];
    }
}
