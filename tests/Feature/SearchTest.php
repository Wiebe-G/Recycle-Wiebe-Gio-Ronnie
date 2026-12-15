<?php

use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $other = User::factory()->create();

    foreach ([[$other, 'Racefiets', 35], [$other, 'Lamp', 10], [$this->user, 'Kinderfiets', 20]] as [$owner, $name, $price]) {
        $owner->listings()->create(['name' => $name, 'description' => 'Goed', 'price' => $price, 'quantity' => 1]);
    }
});

// US-12 Zoeken en filteren

test('filters give the right articles in the right order', function (array $query, array $expected) {
    $listings = $this->actingAs($this->user)
        ->get(route('listings.index', $query))
        ->assertOk()
        ->viewData('page')['props']['listings'];

    expect(collect($listings)->pluck('name')->all())->toBe($expected);
})->with([
    'zoeken' => [['q' => 'fiets', 'sort' => 'name_asc'], ['Kinderfiets', 'Racefiets']],
    'prijs laag naar hoog' => [['sort' => 'price_asc'], ['Lamp', 'Kinderfiets', 'Racefiets']],
    'prijs hoog naar laag' => [['sort' => 'price_desc'], ['Racefiets', 'Kinderfiets', 'Lamp']],
    'min en max' => [['min' => 15, 'max' => 25], ['Kinderfiets']],
    'eigen verbergen' => [['hide_own' => 1, 'sort' => 'price_asc'], ['Lamp', 'Racefiets']],
    'niks gevonden' => [['q' => 'auto'], []],
    'foute filters worden overgeslagen' => [['min' => 'abc', 'sort' => 'price_asc; DROP TABLE listing'], ['Kinderfiets', 'Lamp', 'Racefiets']],
]);
