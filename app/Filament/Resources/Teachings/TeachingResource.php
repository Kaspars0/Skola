<?php

namespace App\Filament\Resources\Teachings;

use App\Filament\Resources\Teachings\Pages\ManageTeachings;
use App\Filament\Support\SchoolScopedResource;
use App\Models\Teaching;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TeachingResource extends SchoolScopedResource
{
    protected static ?string $model = Teaching::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Mācību grupas';

    protected static string|\UnitEnum|null $navigationGroup = 'Skolas dati';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                static::schoolSelector(),
                static::schoolRelation('schoolClass'),
                static::schoolRelation('subject'),
                static::schoolRelation('teacher', statePath: 'teacher_id'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('schoolClass.name')->label('Klase')->sortable(),
                TextColumn::make('subject.name')->label('Priekšmets')->sortable(),
                TextColumn::make('teacher.name')->label('Skolotājs')->searchable()->sortable(),
                TextColumn::make('lessons_count')->counts('lessons')->label('Stundas'),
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
            'index' => ManageTeachings::route('/'),
        ];
    }
}
