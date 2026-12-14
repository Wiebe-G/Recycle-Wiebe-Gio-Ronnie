<?php

use App\Models\Bid;
use App\Models\Listing;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->owner = User::factory()->create();
    $this->other = User::factory()->create();
    $this->listing = $this->owner->listings()->create([
        'name' => 'Fiets', 'description' => 'Goed', 'price' => 35, 'quantity' => 1,
    ]);
});

// US-08 Eigen artikelen beheren

test('owner can change own article', function () {
    $this->actingAs($this->owner)
        ->put(route('listings.update', $this->listing), ['name' => 'Racefiets', 'description' => 'Nieuw', 'price' => 40])
        ->assertRedirect(route('listings.show', $this->listing));

    expect($this->listing->refresh()->only('name', 'description', 'price'))
        ->toBe(['name' => 'Racefiets', 'description' => 'Nieuw', 'price' => 40.0]);
});

test('new photo replaces the old one', function () {
    $old = UploadedFile::fake()->create('oud.jpg', 100, 'image/jpeg')->store('listings', 'public');
    $this->listing->images()->create(['url' => $old]);

    $this->actingAs($this->owner)->put(route('listings.update', $this->listing), [
        'name' => 'Fiets', 'description' => 'Goed', 'price' => 35,
        'photo' => UploadedFile::fake()->create('nieuw.jpg', 100, 'image/jpeg'),
    ])->assertSessionHasNoErrors();

    Storage::disk('public')->assertMissing($old);
    expect($this->listing->images()->count())->toBe(1);
    Storage::disk('public')->assertExists($this->listing->images()->first()->url);
});

test('user can only change own articles', function () {
    $this->actingAs($this->other);
    $this->get(route('listings.edit', $this->listing))->assertForbidden();
    $this->put(route('listings.update', $this->listing), ['name' => 'Gehackt', 'description' => 'x', 'price' => 1])->assertForbidden();
    $this->delete(route('listings.destroy', $this->listing))->assertForbidden();

    expect($this->listing->refresh()->name)->toBe('Fiets');
});

test('sold article cannot be changed or deleted', function () {
    Transaction::create(['sender_id' => $this->other->id, 'receiver_id' => $this->owner->id, 'price' => 35, 'listing_id' => $this->listing->id]);

    $this->actingAs($this->owner);
    $this->get(route('listings.edit', $this->listing))->assertForbidden();
    $this->put(route('listings.update', $this->listing), ['name' => 'Nieuw', 'description' => 'x', 'price' => 1])->assertForbidden();
    $this->delete(route('listings.destroy', $this->listing))->assertForbidden();

    expect(Listing::find($this->listing->id)->name)->toBe('Fiets');
});

test('owner can delete own article with bids and photo', function () {
    $photo = UploadedFile::fake()->create('foto.jpg', 100, 'image/jpeg')->store('listings', 'public');
    $this->listing->images()->create(['url' => $photo]);
    $this->listing->bids()->create(['bidder_id' => $this->other->id, 'price' => 10]);

    $this->actingAs($this->owner)
        ->delete(route('listings.destroy', $this->listing))
        ->assertRedirect(route('listings.index'));

    expect(Listing::count())->toBe(0)->and(Bid::count())->toBe(0);
    Storage::disk('public')->assertMissing($photo);
});
