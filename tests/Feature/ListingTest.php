<?php

use App\Models\Listing;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->user = User::factory()->create();
});

function validListing(array $overrides = []): array
{
    return array_merge([
        'name' => 'Oude racefiets',
        'description' => 'Goede fiets, banden zijn nieuw.',
        'price' => 35,
        'photo' => UploadedFile::fake()->create('fiets.jpg', 100, 'image/jpeg'),
    ], $overrides);
}

// US-03 Artikel aanbieden

test('article without title is invalid', function () {
    $this->actingAs($this->user)
        ->post(route('listings.store'), validListing(['name' => '']))
        ->assertSessionHasErrors(['name' => 'Titel is verplicht.']);

    expect(Listing::count())->toBe(0);
});

test('photo larger than 2 mb is rejected', function () {
    $this->actingAs($this->user)
        ->post(route('listings.store'), validListing([
            'photo' => UploadedFile::fake()->create('groot.jpg', 3000, 'image/jpeg'),
        ]))
        ->assertSessionHasErrors('photo');

    expect(Listing::count())->toBe(0);
});

test('only jpg png webp are allowed', function () {
    $this->actingAs($this->user)
        ->post(route('listings.store'), validListing([
            'photo' => UploadedFile::fake()->create('plaatje.gif', 100, 'image/gif'),
        ]))
        ->assertSessionHasErrors(['photo' => 'Alleen jpg, png of webp.']);

    expect(Listing::count())->toBe(0);
});

test('saved article is in the overview and on the homepage', function () {
    $this->actingAs($this->user)
        ->post(route('listings.store'), validListing())
        ->assertRedirect(route('listings.index'));

    $listing = Listing::first();
    expect($listing->owner_id)->toBe($this->user->id);
    Storage::disk('public')->assertExists($listing->images->first()->url);

    $this->get(route('listings.index'))
        ->assertInertia(fn ($page) => $page->where('listings.0.name', 'Oude racefiets'));

    $this->get(route('home'))
        ->assertInertia(fn ($page) => $page->where('listings.0.name', 'Oude racefiets'));
});
