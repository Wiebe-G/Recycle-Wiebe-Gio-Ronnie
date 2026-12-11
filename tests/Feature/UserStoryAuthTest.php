<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

// US-01 Account aanmaken

test('register with existing email fails', function () {
    User::factory()->create(['email' => 'sanne@example.com']);

    $this->post(route('register.store'), [
        'name' => 'Sanne',
        'email' => 'sanne@example.com',
        'password' => 'Welkom123!',
        'password_confirmation' => 'Welkom123!',
    ])->assertSessionHasErrors('email');

    expect(User::where('email', 'sanne@example.com')->count())->toBe(1);
    $this->assertGuest();
});

test('register needs name, email and password', function () {
    $this->post(route('register.store'), [])
        ->assertSessionHasErrors(['name', 'email', 'password']);

    $this->assertGuest();
});

test('password is stored as hash', function () {
    $this->post(route('register.store'), [
        'name' => 'Tim',
        'email' => 'tim@example.com',
        'password' => 'Welkom123!',
        'password_confirmation' => 'Welkom123!',
    ]);

    $user = User::where('email', 'tim@example.com')->first();

    expect($user->password)->not->toBe('Welkom123!')
        ->and(Hash::check('Welkom123!', $user->password))->toBeTrue();
});

// US-02 Inloggen

test('login with wrong password shows dutch message', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'fout-wachtwoord',
    ])->assertSessionHasErrors(['email' => 'E-mail of wachtwoord onjuist.']);

    $this->assertGuest();
});

test('login with correct data goes to dashboard', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('user pages are not visible without login', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('listings.index'))->assertRedirect(route('login'));
    $this->get(route('listings.create'))->assertRedirect(route('login'));
});
