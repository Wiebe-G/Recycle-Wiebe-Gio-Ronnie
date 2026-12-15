<?php

use App\Models\Report;
use App\Models\User;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->user = User::factory()->create();
    $this->listing = $this->owner->listings()->create([
        'name' => 'Fiets', 'description' => 'Goed', 'price' => 35, 'quantity' => 1,
    ]);
});

// US-11 Artikel melden

test('report is saved once per user', function () {
    $this->actingAs($this->user);
    $this->post(route('reports.store', $this->listing), ['reason' => 'Nepproduct'])->assertRedirect(route('listings.show', $this->listing));
    $this->post(route('reports.store', $this->listing), ['reason' => 'Nog een keer']);

    expect(Report::where('listing_id', $this->listing->id)->where('user_id', $this->user->id)->pluck('reason')->all())->toBe(['Nepproduct']);

    $this->get(route('listings.show', $this->listing))
        ->assertInertia(fn ($page) => $page->where('listing.isReported', true));
});

test('report needs a short reason', function (mixed $reason) {
    $this->actingAs($this->user)
        ->post(route('reports.store', $this->listing), ['reason' => $reason])
        ->assertSessionHasErrors('reason');

    expect(Report::count())->toBe(0);
})->with(['leeg' => '', 'spaties' => '   ', 'te lang' => str_repeat('a', 256), 'lijst' => [['x']]]);

test('user cannot report own article', function () {
    $this->actingAs($this->owner)
        ->post(route('reports.store', $this->listing))
        ->assertForbidden();

    expect(Report::count())->toBe(0);
});

test('guests cannot report', function () {
    $this->post(route('reports.store', $this->listing))->assertRedirect(route('login'));
});
