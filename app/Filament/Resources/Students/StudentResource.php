<?php

namespace App\Filament\Resources\Students;

use App\Filament\Resources\Students\Pages\ManageStudents;
use App\Filament\Support\SchoolScopedResource;
use App\Models\Student;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StudentResource extends SchoolScopedResource
{
    protected static ?string $model = Student::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Skolēni';

    protected static string|\UnitEnum|null $navigationGroup = 'Skolas dati';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                static::schoolSelector(),
                TextInput::make('first_name')->label('Vārds')->required()->maxLength(80),
                TextInput::make('last_name')->label('Uzvārds')->required()->maxLength(80),
                static::schoolRelation('schoolClass', statePath: 'school_class_id'),
                Select::make('user_id')
                    ->label('Skolēna konts')
                    ->options(fn (Get $get): array => User::query()
                        ->where('school_id', static::selectedSchoolId($get))
                        ->where('role', User::STUDENT)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->placeholder('Bez konta'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('first_name')->label('Vārds')->searchable()->sortable(),
                TextColumn::make('last_name')->label('Uzvārds')->searchable()->sortable(),
                TextColumn::make('schoolClass.name')->label('Klase')->sortable(),
                TextColumn::make('user.email')->label('E-pasts')->placeholder('—'),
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
            'index' => ManageStudents::route('/'),
        ];
    }
}
