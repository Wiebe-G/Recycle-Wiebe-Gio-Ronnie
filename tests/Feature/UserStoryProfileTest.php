<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

// US-07 Profiel beheren

beforeEach(fn () => app()->setLocale('nl'));

test('new password needs the old password first', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'fout-wachtwoord',
            'password' => 'nieuw-wachtwoord',
            'password_confirmation' => 'nieuw-wachtwoord',
        ])
        ->assertSessionHasErrors(['current_password' => 'Je huidige wachtwoord klopt niet.']);

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('changing the password gives a confirmation', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'nieuw-wachtwoord',
            'password_confirmation' => 'nieuw-wachtwoord',
        ])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.message', 'Je wachtwoord is aangepast.');

    expect(Hash::check('nieuw-wachtwoord', $user->refresh()->password))->toBeTrue();
});

test('changing name and email gives a confirmation', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => 'Nieuwe Naam', 'email' => 'nieuw@recycle.test'])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.message', 'Je profiel is opgeslagen.');

    expect($user->refresh()->name)->toBe('Nieuwe Naam');
});

test('name with broken characters is rejected', function () {
    $user = User::factory()->create(['name' => 'Oud']);

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => "abc\xFF", 'email' => $user->email])
        ->assertBadRequest();

    expect($user->refresh()->name)->toBe('Oud');
});
