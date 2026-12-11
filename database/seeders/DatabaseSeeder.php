<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Testaccounts voor elke rol. Wachtwoord: 123456789 (alleen om te testen).
     */
    public function run(): void
    {
        // Nooit testaccounts met een simpel wachtwoord op de echte server.
        if (app()->environment('production')) {
            return;
        }

        $accounts = [
            ['Klant', 'klant@recycle.test', null],
            ['Medewerker', 'medewerker@recycle.test', Role::MEDEWERKER],
            ['Beheerder', 'beheerder@recycle.test', Role::ADMIN],
        ];

        foreach ($accounts as [$name, $email, $role]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => '123456789'],
            );

            if ($role) {
                $user->roles()->firstOrCreate(['name' => $role]);
            } elseif (DB::table('wallet')->where('user_id', $user->id)->doesntExist()) {
                // De klant krijgt 100 Recy's om mee te testen.
                DB::table('wallet')->insert([
                    'user_id' => $user->id,
                    'amount' => 100,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
