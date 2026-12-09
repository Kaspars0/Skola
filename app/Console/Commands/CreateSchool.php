<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** php artisan school:create "Rīgas 2. vidusskola" rigas2 admin@rigas2.lv */
class CreateSchool extends Command
{
    protected $signature = 'school:create {name} {code} {admin_email}';

    protected $description = 'Izveido jaunu skolu un tās administratoru';

    public function handle(): int
    {
        DB::transaction(function () {
            $school = School::create(['name' => $this->argument('name'), 'code' => $this->argument('code')]);
            $password = Str::password(14);
            $admin = new User(['name' => 'Administrators', 'email' => $this->argument('admin_email'), 'password' => $password]);
            $admin->role = User::ADMIN;
            $admin->school_id = $school->id;
            $admin->save();
            $this->info("Skola #{$school->id} izveidota. Admina parole: {$password}");
        });

        return self::SUCCESS;
    }
}
