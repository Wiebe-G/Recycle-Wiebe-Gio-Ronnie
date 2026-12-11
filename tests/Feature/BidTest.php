<?php

use App\Models\Bid;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seller = User::factory()->create();
    $this->buyer = User::factory()->create();
    DB::table('wallet')->insert(['user_id' => $this->buyer->id, 'amount' => 50]);
    DB::table('wallet')->insert(['user_id' => $this->seller->id, 'amount' => 50]);
    $this->listing = $this->seller->listings()->create([
        'name' => 'Fiets', 'description' => 'Goed', 'price' => 35, 'quantity' => 1,
    ]);
});

// US-04 Bieden op artikel

test('bid is saved and shown at the article', function (int $price) {
    $this->actingAs($this->buyer)
        ->post(route('bids.store', $this->listing), ['price' => $price])
        ->assertRedirect(route('listings.show', $this->listing));

    $this->get(route('listings.show', $this->listing))
        ->assertInertia(fn ($page) => $page
            ->component('listings/show')
            ->where('bids.0.bidder', 'Jij')
            ->where('bids.0.price', $price));
})->with([30, 50]);

test('bid higher than balance is rejected', function () {
    $this->actingAs($this->buyer)
        ->post(route('bids.store', $this->listing), ['price' => 60])
        ->assertSessionHasErrors(['price' => 'Je bod is hoger dan je saldo.']);

    expect(Bid::count())->toBe(0);
});

test('user cannot bid on own article', function () {
    $this->actingAs($this->seller)
        ->post(route('bids.store', $this->listing), ['price' => 10])
        ->assertSessionHasErrors(['price' => 'Je kunt niet op je eigen artikel bieden.']);

    expect(Bid::count())->toBe(0);
});

test('invalid amount is rejected', function (mixed $price) {
    $this->actingAs($this->buyer)
        ->post(route('bids.store', $this->listing), ['price' => $price])
        ->assertSessionHasErrors('price');

    expect(Bid::count())->toBe(0);
})->with([0, -10, 'abc', '', '10.5']);

test('user cannot bid on a sold article', function () {
    Transaction::create([
        'sender_id' => $this->buyer->id, 'receiver_id' => $this->seller->id,
        'price' => 20, 'listing_id' => $this->listing->id,
    ]);

    $this->actingAs($this->buyer)
        ->post(route('bids.store', $this->listing), ['price' => 10])
        ->assertSessionHasErrors(['price' => 'Dit artikel is al verkocht.']);

    expect(Bid::count())->toBe(0);
});

test('guests cannot see or bid on an article', function () {
    $this->get(route('listings.show', $this->listing))->assertRedirect(route('login'));
    $this->post(route('bids.store', $this->listing), ['price' => 10])->assertRedirect(route('login'));
});

// US-06 Saldo bekijken

test('balance is on every page and changes right away', function () {
    $this->actingAs($this->buyer)
        ->get(route('listings.index'))
        ->assertInertia(fn ($page) => $page->where('auth.balance', 50));

    DB::table('wallet')->insert(['user_id' => $this->buyer->id, 'amount' => 20]);

    $this->get(route('transactions.index'))
        ->assertInertia(fn ($page) => $page->where('auth.balance', 70));
});

test('only customers get a balance', function () {
    $this->buyer->roles()->create(['name' => 'admin']);

    $this->actingAs($this->buyer)
        ->get(route('admin.dashboard'))
        ->assertInertia(fn ($page) => $page->where('auth.balance', null));
});
