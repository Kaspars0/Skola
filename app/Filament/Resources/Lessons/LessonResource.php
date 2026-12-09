<?php

namespace App\Filament\Resources\Lessons;

use App\Filament\Resources\Lessons\Pages\ManageLessons;
use App\Filament\Support\SchoolScopedResource;
use App\Models\Lesson;
use App\Models\Teaching;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LessonResource extends SchoolScopedResource
{
    protected static ?string $model = Lesson::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Stundu saraksts';

    protected static string|\UnitEnum|null $navigationGroup = 'Skolas dati';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                static::schoolSelector(),
                static::schoolRelation('teaching', 'id')
                    ->getOptionLabelFromRecordUsing(fn (Teaching $record): string => "{$record->schoolClass->name} · {$record->subject->name}"),
                Select::make('weekday')
                    ->label('Nedēļas diena')
                    ->options([1 => 'Pirmdiena', 2 => 'Otrdiena', 3 => 'Trešdiena', 4 => 'Ceturtdiena', 5 => 'Piektdiena'])
                    ->required(),
                TextInput::make('lesson_no')->label('Stundas numurs')->numeric()->minValue(1)->maxValue(9)->required(),
                TextInput::make('room')->label('Kabinetā')->maxLength(20),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('weekday')->label('Diena')->formatStateUsing(fn (int $state): string => [1 => 'Pirmdiena', 2 => 'Otrdiena', 3 => 'Trešdiena', 4 => 'Ceturtdiena', 5 => 'Piektdiena'][$state] ?? '—')->sortable(),
                TextColumn::make('lesson_no')->label('Stunda')->sortable(),
                TextColumn::make('teaching.subject.name')->label('Priekšmets'),
                TextColumn::make('teaching.schoolClass.name')->label('Klase'),
                TextColumn::make('room')->label('Kabinetā')->placeholder('—'),
            ])
            ->recordActions([
                static::editAction(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLessons::route('/'),
        ];
    }
}
