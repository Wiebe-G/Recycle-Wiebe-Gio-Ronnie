<?php

use App\Models\User;

// US-10 Uitloggen

test('logging out removes the session and goes to the homepage', function () {
    $this->actingAs(User::factory()->create())
        ->withSession(['geheim' => 'test'])
        ->post(route('logout'))
        ->assertRedirect(route('home'))
        ->assertSessionMissing('geheim');

    $this->assertGuest();
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});
