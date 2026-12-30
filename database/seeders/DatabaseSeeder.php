<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
	/**
	 * Testaccounts voor elke rol. Wachtwoord: password (alleen om te testen).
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

		$CustRole = Role::create([
			'id' => 1,
			'name' => 'klant',
		]);

		$EmpRole = Role::create([
			'id' => 2,
			'name' => 'medewerker'
		]);

		$AdmRole = Role::create([
			'id' => 3,
			'name' => 'admin'
		]);

		User::create([
			'name' => 'Klant',
			'email' => 'klant@example.com',
			'password' => bcrypt('password'),
			'status' => 'actief',
			'role_id' => $CustRole->id,
		]);

		User::create([
			'name' => 'Medewerker',
			'email' => 'medewerker@recyclo.nl',
			'password' => bcrypt('password'),
			'status' => 'actief',
			'role_id' => $EmpRole->id,
		]);

		User::create([
			'name' => 'Beheerder',
			'email' => 'admin@recyclo.nl',
			'password' => bcrypt('password'),
			'status' => 'actief',
			'role_id' => $AdmRole->id,
		]);


//        $this->call(TransactionSeeder::class);
    }
}
