<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\School;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class UserResource extends \Filament\Resources\Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Lietotāji';

    protected static string|\UnitEnum|null $navigationGroup = 'Pārvaldība';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Vārds, uzvārds')->required()->maxLength(255),
                TextInput::make('email')->label('E-pasts')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
                Select::make('role')
                    ->label('Loma')
                    ->options(fn (): array => auth()->user()->isSuperadmin()
                        ? [
                            User::ADMIN => 'Skolas administrators',
                            User::TEACHER => 'Skolotājs',
                            User::STUDENT => 'Skolēns',
                        ]
                        : [
                            User::TEACHER => 'Skolotājs',
                            User::STUDENT => 'Skolēns',
                        ])
                    ->required(),
                Select::make('school_id')
                    ->label('Skola')
                    ->options(fn (): array => School::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->required()
                    ->visible(fn (string $operation): bool => $operation === 'create' && auth()->user()->isSuperadmin()),
                TextInput::make('password')
                    ->label('Parole')
                    ->password()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->minLength(8)
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Lietotājs')->searchable()->sortable(),
                TextColumn::make('email')->label('E-pasts')->searchable(),
                TextColumn::make('role')
                    ->label('Loma')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        User::ADMIN => 'Administrators',
                        User::TEACHER => 'Skolotājs',
                        User::STUDENT => 'Skolēns',
                        default => $state,
                    }),
                TextColumn::make('school.name')->label('Skola')->visible(fn (): bool => auth()->user()->isSuperadmin()),
            ])
            ->recordActions([
                EditAction::make()->using(function (User $record, array $data): User {
                    $role = $data['role'] ?? '';
                    $allowedRoles = auth()->user()->isSuperadmin()
                        ? [User::ADMIN, User::TEACHER, User::STUDENT]
                        : [User::TEACHER, User::STUDENT];
                    abort_unless(in_array($role, $allowedRoles, true), 403);

                    $record->fill([
                        'name' => $data['name'],
                        'email' => $data['email'],
                    ]);
                    $record->role = $role;

                    if (filled($data['password'] ?? null)) {
                        $record->password = $data['password'];
                    }

                    $record->save();

                    return $record;
                }),
                DeleteAction::make()->visible(fn (User $record): bool => $record->id !== auth()->id()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (auth()->user()->isSuperadmin()) {
            return $query->where('role', '!=', User::SUPERADMIN);
        }

        return $query
            ->where('school_id', auth()->user()->school_id)
            ->whereIn('role', [User::TEACHER, User::STUDENT]);
    }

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
        return static::canManageUser($record);
    }

    public static function canDelete(Model $record): bool
    {
        return static::canManageUser($record) && $record->id !== auth()->id();
    }

    private static function canManageUser(Model $record): bool
    {
        $user = auth()->user();

        return $user?->isAdmin()
            && $record->role !== User::SUPERADMIN
            && ($user->isSuperadmin() || (
                (int) $record->school_id === (int) $user->school_id
                && in_array($record->role, [User::TEACHER, User::STUDENT], true)
            ));
    }
}
