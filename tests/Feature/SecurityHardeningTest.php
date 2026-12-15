<?php

use App\Models\Bid;
use App\Models\Listing;
use App\Models\User;
use App\Models\Wallet;

beforeEach(function () {
    $this->user = User::factory()->create();
    Wallet::create(['user_id' => $this->user->id, 'amount' => 100]);
    $this->listing = User::factory()->create()->listings()->create([
        'name' => 'Fiets', 'description' => 'Goed', 'price' => 35, 'quantity' => 1,
    ]);
});

test('broken input is rejected everywhere', function (string $method, string $url, array $data) {
    $this->actingAs($this->user)->call($method, $url, $data)->assertBadRequest();

    expect(Listing::count())->toBe(1);
})->with([
    'titel' => ['POST', '/listings', ['name' => "abc\xFF"]],
    'omschrijving' => ['POST', '/listings', ['description' => "abc\xFF"]],
    'zoeken' => ['GET', '/listings', ['q' => "\xFF"]],
    'diep in een lijst' => ['POST', '/listings', ['a' => ['b' => ["\xFF"]]]],
]);

test('a list instead of text does not crash login or register', function (string $url, array $data) {
    $this->post($url, $data)->assertBadRequest();
})->with([
    ['/login', ['email' => ['a@b.nl'], 'password' => 'x']],
    ['/login', ['email' => 'a@b.nl', 'password' => ['x']]],
    ['/register', ['name' => 'a', 'email' => ['a@b.nl']]],
]);

test('bidding too fast is stopped', function () {
    $this->actingAs($this->user);

    foreach (range(1, 20) as $i) {
        $this->post(route('bids.store', $this->listing), ['price' => 1])->assertSessionHasNoErrors();
    }

    $this->post(route('bids.store', $this->listing), ['price' => 1])->assertSessionHasErrors('price');
    expect(Bid::count())->toBe(20);

    $this->travel(61)->seconds();
    $this->post(route('bids.store', $this->listing), ['price' => 1])->assertSessionHasNoErrors();
});

test('too many new accounts are stopped', function () {
    foreach (range(1, 11) as $i) {
        $response = $this->post(route('register.store'), [
            'name' => 'Nep', 'email' => "nep{$i}@recycle.test",
            'password' => 'wachtwoord1', 'password_confirmation' => 'wachtwoord1',
        ]);
        auth()->logout();
    }

    $response->assertSessionHasErrors('email');
    expect(User::where('name', 'Nep')->count())->toBe(10);
});

test('pages cannot be loaded in a frame', function () {
    $this->get(route('home'))
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('other devices are logged out after a new password', function () {
    $this->post(route('login.store'), ['email' => $this->user->email, 'password' => 'password']);
    $this->get(route('dashboard'))->assertOk();

    // Het wachtwoord wordt op een ander apparaat veranderd.
    User::find($this->user->id)->update(['password' => 'nieuw-wachtwoord']);
    auth()->forgetGuards();

    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('password spraying across many accounts is stopped', function () {
    foreach (range(1, 25) as $i) {
        User::factory()->create(['email' => "spray{$i}@recycle.test"]);
    }

    $blocked = false;
    foreach (range(1, 25) as $i) {
        $status = $this->post(route('login.store'), [
            'email' => "spray{$i}@recycle.test", 'password' => 'guess',
        ])->status();
        if ($status === 429) {
            $blocked = true;
            break;
        }
    }

    expect($blocked)->toBeTrue();
});

test('asking for many password reset mails is stopped', function () {
    $blocked = false;
    foreach (range(1, 10) as $i) {
        $status = $this->post(route('password.email'), ['email' => "x{$i}@recycle.test"])->status();
        if ($status === 429) {
            $blocked = true;
            break;
        }
    }

    expect($blocked)->toBeTrue();
});
