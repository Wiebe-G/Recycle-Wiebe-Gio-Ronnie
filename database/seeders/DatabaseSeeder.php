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

		$accounts = [
			['Klant', 'klant@recycle.test', $CustRole->id],
			['Medewerker', 'medewerker@recycle.test', $EmpRole->id],
			['Beheerder', 'beheerder@recycle.test', $AdmRole->id],
		];

		foreach ($accounts as $account) {
			User::create([
				'name' => $account[0],
				'email' => $account[1],
				'password' => bcrypt('password'),
				'status' => 'actief',
				'role_id' => $account[2],
			]);
		}

//        $this->call(TransactionSeeder::class);
    }
}
