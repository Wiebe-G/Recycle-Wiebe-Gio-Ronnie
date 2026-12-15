<?php

use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;

beforeEach(function () {
    $this->seller = User::factory()->create();
    $this->buyer = User::factory()->create();
    Wallet::create(['user_id' => $this->buyer->id, 'amount' => 100]);
    $this->listing = $this->seller->listings()->create([
        'name' => 'Fiets', 'description' => 'Goed', 'price' => 35, 'quantity' => 1,
    ]);
    $this->bid = $this->listing->bids()->create(['bidder_id' => $this->buyer->id, 'price' => 80]);
});

// US-09 Bod accepteren

test('accepting a bid moves the balance and sells the article', function () {
    $this->actingAs($this->seller)
        ->post(route('bids.accept', [$this->listing, $this->bid]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('listings.show', $this->listing));

    expect($this->buyer->balance())->toBe(20)
        ->and($this->seller->balance())->toBe(80)
        ->and(Transaction::count())->toBe(1)
        ->and($this->listing->isSold())->toBeTrue();

    $this->get(route('listings.index'))
        ->assertInertia(fn ($page) => $page->where('listings.0.isSold', true)->where('auth.balance', 80));

    $this->get(route('home'))
        ->assertInertia(fn ($page) => $page->where('listings.0.isSold', true));

    $this->actingAs($this->buyer)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('latestListings.0.isSold', true));
});

test('only the owner can accept a bid', function () {
    $this->actingAs($this->buyer)
        ->post(route('bids.accept', [$this->listing, $this->bid]))
        ->assertForbidden();

    expect(Transaction::count())->toBe(0);
});

test('an article can only be sold once', function () {
    $this->actingAs($this->seller)->post(route('bids.accept', [$this->listing, $this->bid]));

    $this->post(route('bids.accept', [$this->listing, $this->bid]))
        ->assertSessionHasErrors(['bid' => 'Dit artikel is al verkocht.']);

    expect(Transaction::count())->toBe(1)->and($this->buyer->balance())->toBe(20);
});

test('balance is checked again when accepting', function () {
    $second = $this->seller->listings()->create([
        'name' => 'Lamp', 'description' => 'Goed', 'price' => 80, 'quantity' => 1,
    ]);
    $secondBid = $second->bids()->create(['bidder_id' => $this->buyer->id, 'price' => 80]);

    $this->actingAs($this->seller)->post(route('bids.accept', [$this->listing, $this->bid]));

    $this->post(route('bids.accept', [$second, $secondBid]))
        ->assertSessionHasErrors(['bid' => 'De bieder heeft niet genoeg saldo meer.']);

    expect($second->isSold())->toBeFalse()->and($this->buyer->balance())->toBe(20);
});

test('bid of another article cannot be accepted', function () {
    $other = $this->seller->listings()->create([
        'name' => 'Lamp', 'description' => 'Goed', 'price' => 80, 'quantity' => 1,
    ]);

    $this->actingAs($this->seller)
        ->post(route('bids.accept', [$other, $this->bid]))
        ->assertNotFound();
});
