<?php

use App\Models\Listing;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;

function medewerker(): User
{
    $user = User::factory()->create();
    $user->roles()->create(['name' => Role::MEDEWERKER]);

    return $user;
}

test('medewerker sees the current balance of each klant', function () {
    $anna = User::factory()->create(['name' => 'Anna']);
    $bram = User::factory()->create(['name' => 'Bram']);
    Wallet::create(['user_id' => $anna->id, 'amount' => 100]);
    Wallet::create(['user_id' => $anna->id, 'amount' => -30]);

    $this->actingAs(medewerker())
        ->get(route('medewerker.balances'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('medewerker/balances')
            ->has('klanten', 2)
            ->where('klanten.0.name', 'Anna')
            ->where('klanten.0.balance', 70)
            ->where('klanten.1.name', 'Bram')
            ->where('klanten.1.balance', 0));
});

test('medewerkers and admins are not listed as klant', function () {
    $admin = User::factory()->create();
    $admin->roles()->create(['name' => Role::ADMIN]);

    $this->actingAs(medewerker())
        ->get(route('medewerker.balances'))
        ->assertInertia(fn ($page) => $page->has('klanten', 0));
});

test('balance is updated automatically after a transaction', function () {
    $koper = User::factory()->create();
    $verkoper = User::factory()->create();
    Wallet::create(['user_id' => $koper->id, 'amount' => 100]);
    $listing = Listing::create([
        'owner_id' => $verkoper->id, 'name' => 'Fiets', 'description' => 'Goed', 'price' => 40, 'quantity' => 1,
    ]);

    Transaction::create([
        'sender_id' => $koper->id, 'receiver_id' => $verkoper->id, 'price' => 40, 'listing_id' => $listing->id,
    ]);

    expect($koper->balance())->toBe(60)
        ->and($verkoper->balance())->toBe(40);
});

test('medewerker sees the last transaction of each klant', function () {
    $anna = User::factory()->create(['name' => 'Anna']);
    $bram = User::factory()->create(['name' => 'Bram']);
    User::factory()->create(['name' => 'Carla']);
    $listing = Listing::create([
        'owner_id' => $bram->id, 'name' => 'Fiets', 'description' => 'Goed', 'price' => 40, 'quantity' => 1,
    ]);

    $old = Transaction::create([
        'sender_id' => $anna->id, 'receiver_id' => $bram->id, 'price' => 10, 'listing_id' => $listing->id,
    ]);
    $old->forceFill(['created_at' => now()->subDay()])->save();
    $new = Transaction::create([
        'sender_id' => $anna->id, 'receiver_id' => $bram->id, 'price' => 40, 'listing_id' => $listing->id,
    ]);

    $this->actingAs(medewerker())
        ->get(route('medewerker.balances'))
        ->assertInertia(fn ($page) => $page
            ->where('klanten.0.lastTransaction.id', $new->id)
            ->where('klanten.0.lastTransaction.type', 'gekocht')
            ->where('klanten.0.lastTransaction.amount', -40)
            ->where('klanten.0.lastTransaction.listing', 'Fiets')
            ->where('klanten.0.lastTransaction.otherParty', 'Bram')
            ->where('klanten.1.lastTransaction.type', 'verkocht')
            ->where('klanten.1.lastTransaction.amount', 40)
            ->where('klanten.1.lastTransaction.otherParty', 'Anna')
            ->where('klanten.2.name', 'Carla')
            ->where('klanten.2.lastTransaction', null));
});

test('medewerker can load all transactions of one klant, newest first', function () {
    $anna = User::factory()->create(['name' => 'Anna']);
    $bram = User::factory()->create(['name' => 'Bram']);
    $carla = User::factory()->create(['name' => 'Carla']);
    $listing = Listing::create([
        'owner_id' => $bram->id, 'name' => 'Fiets', 'description' => 'Goed', 'price' => 40, 'quantity' => 1,
    ]);

    $first = Transaction::create([
        'sender_id' => $anna->id, 'receiver_id' => $bram->id, 'price' => 10, 'listing_id' => $listing->id,
    ]);
    $first->forceFill(['created_at' => now()->subDay()])->save();
    $second = Transaction::create([
        'sender_id' => $bram->id, 'receiver_id' => $anna->id, 'price' => 25, 'listing_id' => $listing->id,
    ]);
    // Transactie zonder Anna mag niet meekomen.
    Transaction::create([
        'sender_id' => $carla->id, 'receiver_id' => $bram->id, 'price' => 5, 'listing_id' => $listing->id,
    ]);

    $this->actingAs(medewerker())
        ->getJson(route('medewerker.balances.transactions', $anna))
        ->assertOk()
        ->assertJsonCount(2, 'transactions')
        ->assertJsonPath('transactions.0.id', $second->id)
        ->assertJsonPath('transactions.0.type', 'verkocht')
        ->assertJsonPath('transactions.0.amount', 25)
        ->assertJsonPath('transactions.1.id', $first->id)
        ->assertJsonPath('transactions.1.type', 'gekocht')
        ->assertJsonPath('transactions.1.amount', -10);
});

test('transactions popup is only for klanten and only for medewerkers', function () {
    $klant = User::factory()->create();
    $admin = User::factory()->create();
    $admin->roles()->create(['name' => Role::ADMIN]);

    $this->actingAs($klant)
        ->getJson(route('medewerker.balances.transactions', $klant))
        ->assertForbidden();

    $this->actingAs(medewerker())
        ->getJson(route('medewerker.balances.transactions', $admin))
        ->assertNotFound();
});

test('klant cannot see the klantbalans page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('medewerker.balances'))
        ->assertForbidden();
});

test('seeder creates test transactions and the balances add up', function () {
    $this->seed();

    $klant = User::where('email', 'klant@recycle.test')->first();

    expect(Transaction::count())->toBe(30)
        // Elke transactie maakt 2 boekingen, plus 1 startsaldo per testklant.
        ->and(Wallet::count())->toBe(30 * 2 + 6)
        ->and(Wallet::sum('amount'))->toEqual(6 * 250)
        ->and($klant->balance())->toBe(
            250
            + (int) Transaction::where('receiver_id', $klant->id)->sum('price')
            - (int) Transaction::where('sender_id', $klant->id)->sum('price')
        );
});
