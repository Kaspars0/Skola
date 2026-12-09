<?php

namespace App\Filament\Widgets;

use App\Models\Grade;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teaching;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SchoolStatsOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Skolas pārskats';

    protected function getStats(): array
    {
        return [
            Stat::make('Klases', SchoolClass::query()->count())
                ->description('Aktīvās mācību grupas'),
            Stat::make('Skolēni', Student::query()->count())
                ->description('Reģistrētie skolēni'),
            Stat::make('Skolotāji', $this->teacherCount())
                ->description('Lietotāju konti'),
            Stat::make('Atzīmes', Grade::query()->count())
                ->description('Saglabātie vērtējumi'),
            ...(auth()->user()->isSuperadmin()
                ? [Stat::make('Skolas', School::query()->count())->description('Pārvaldītās skolas')]
                : []),
            Stat::make('Mācību grupas', Teaching::query()->count())
                ->description('Klases un priekšmeti'),
        ];
    }

    private function teacherCount(): int
    {
        $query = User::query()->where('role', User::TEACHER);
        $user = auth()->user();

        if ($user->isSuperadmin()) {
            if (session()->has('school_id')) {
                $query->where('school_id', session('school_id'));
            }
        } else {
            $query->where('school_id', $user->school_id);
        }

        return $query->count();
    }
}
