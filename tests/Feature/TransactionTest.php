<?php

use App\Models\Transaction;
use App\Models\User;

// US-05 Transacties inzien

test('user sees only own transactions', function () {
    [$user, $other, $third] = User::factory()->count(3)->create();

    $sell = function (User $seller, User $buyer, string $name) {
        $listing = $seller->listings()->create([
            'name' => $name, 'description' => 'Goed', 'price' => 10, 'quantity' => 1,
        ]);

        Transaction::create([
            'sender_id' => $buyer->id, 'receiver_id' => $seller->id,
            'price' => 20, 'listing_id' => $listing->id,
        ]);
    };

    $sell($other, $user, 'Gekocht');
    $this->travel(1)->minutes();
    $sell($user, $other, 'Verkocht');
    $sell($other, $third, 'Van anderen');

    $this->actingAs($user)
        ->get(route('transactions.index', ['user_id' => $third->id]))
        ->assertInertia(fn ($page) => $page
            ->component('transactions/index')
            ->has('transactions', 2)
            ->where('transactions.0.listing', 'Verkocht')
            ->where('transactions.0.type', 'verkoop')
            ->where('transactions.0.price', 20)
            ->has('transactions.0.date')
            ->where('transactions.1.listing', 'Gekocht')
            ->where('transactions.1.type', 'aankoop'));
});

test('new user has no transactions', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('transactions.index'))
        ->assertInertia(fn ($page) => $page->has('transactions', 0));
});

test('guests are sent to the login page', function () {
    $this->get(route('transactions.index'))->assertRedirect(route('login'));
});
