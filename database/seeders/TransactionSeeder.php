<?php

namespace Database\Seeders;

use App\Models\Listing;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;

/**
 * Testdata voor de klantbalans pagina: klanten, artikelen en transacties
 * verspreid over de afgelopen 3 maanden.
 */
class TransactionSeeder extends Seeder
{
    public function run(): void
    {
        // Niet dubbel seeden als er al transacties zijn.
        if (Transaction::exists()) {
            return;
        }

        // Altijd dezelfde "willekeurige" data, makkelijk om mee te testen.
        mt_srand(42);

        $klanten = collect([
            ['Klant', 'klant@recycle.test'],
            ['Anna de Vries', 'anna@recycle.test'],
            ['Bram Jansen', 'bram@recycle.test'],
            ['Carla Bakker', 'carla@recycle.test'],
            ['Daan Visser', 'daan@recycle.test'],
            ['Eva Smit', 'eva@recycle.test'],
        ])->map(fn ($klant) => User::updateOrCreate(
            ['email' => $klant[1]],
            ['name' => $klant[0], 'password' => 'password'],
        ));

        // Iedereen begint met een startsaldo.
        foreach ($klanten as $klant) {
            Wallet::create(['user_id' => $klant->id, 'amount' => 250]);
        }

        $artikelen = [
            ['Fiets', 45], ['Boekenkast', 30], ['Lamp', 12], ['Winterjas', 25],
            ['Koffiezetapparaat', 18], ['Bureaustoel', 35], ['Spiegel', 15], ['Skateboard', 20],
            ['Plantenbak', 8], ['Gitaar', 60], ['Tafel', 40], ['Speelgoedkist', 10],
        ];

        foreach (range(1, 30) as $i) {
            [$naam, $prijs] = $artikelen[mt_rand(0, count($artikelen) - 1)];
            $verkoper = $klanten[mt_rand(0, $klanten->count() - 1)];
            $koper = $klanten->reject(fn (User $klant) => $klant->is($verkoper))->values();
            $koper = $koper[mt_rand(0, $koper->count() - 1)];

            $listing = Listing::create([
                'owner_id' => $verkoper->id,
                'name' => $naam,
                'description' => "Tweedehands {$naam}, nog in goede staat.",
                'price' => $prijs,
                'quantity' => 1,
            ]);

            $datum = now()->subDays(mt_rand(0, 90))->setTime(mt_rand(9, 20), mt_rand(0, 59));

            // Transaction::create boekt automatisch de saldo's van koper en verkoper.
            $transaction = new Transaction([
                'sender_id' => $koper->id,
                'receiver_id' => $verkoper->id,
                'price' => $prijs,
                'listing_id' => $listing->id,
            ]);
            $transaction->created_at = $datum;
            $transaction->updated_at = $datum;
            $transaction->save();
        }
    }
}
