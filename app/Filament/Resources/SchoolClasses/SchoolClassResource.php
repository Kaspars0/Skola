<?php

namespace App\Filament\Resources\SchoolClasses;

use App\Filament\Resources\SchoolClasses\Pages\ManageSchoolClasses;
use App\Filament\Support\SchoolScopedResource;
use App\Models\SchoolClass;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SchoolClassResource extends SchoolScopedResource
{
    protected static ?string $model = SchoolClass::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Klases';

    protected static string|\UnitEnum|null $navigationGroup = 'Skolas dati';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                static::schoolSelector(),
                TextInput::make('name')->label('Klase')->required()->maxLength(20),
                TextInput::make('grade_level')->label('Klase (pakāpe)')->numeric()->minValue(1)->maxValue(12)->required(),
                TextInput::make('academic_year')->label('Mācību gads')->required()->maxLength(9),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Klase')->searchable()->sortable(),
                TextColumn::make('grade_level')->label('Pakāpe')->sortable(),
                TextColumn::make('academic_year')->label('Mācību gads')->sortable(),
                TextColumn::make('students_count')->counts('students')->label('Skolēni'),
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
            'index' => ManageSchoolClasses::route('/'),
        ];
    }
}
