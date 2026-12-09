<?php

namespace App\Filament\Resources\Students\Pages;

use App\Filament\Resources\Pages\ManageSchoolRecords;
use App\Filament\Resources\Students\StudentResource;

class ManageStudents extends ManageSchoolRecords
{
    protected static string $resource = StudentResource::class;
}
