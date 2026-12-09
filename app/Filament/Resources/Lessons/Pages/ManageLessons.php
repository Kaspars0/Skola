<?php

namespace App\Filament\Resources\Lessons\Pages;

use App\Filament\Resources\Lessons\LessonResource;
use App\Filament\Resources\Pages\ManageSchoolRecords;

class ManageLessons extends ManageSchoolRecords
{
    protected static string $resource = LessonResource::class;
}
