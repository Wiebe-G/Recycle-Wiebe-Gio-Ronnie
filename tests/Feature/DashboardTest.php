<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('dashboard shows balance and own listing count', function () {
    $user = User::factory()->create();
    DB::table('wallet')->insert(['user_id' => $user->id, 'amount' => 50]);
    $user->listings()->create(['name' => 'Fiets', 'description' => 'Goed', 'price' => 10, 'quantity' => 1]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->where('stats.balance', 50)
            ->where('stats.listings', 1)
            ->where('stats.transactions', 0));
});
