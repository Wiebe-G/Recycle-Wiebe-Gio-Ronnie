<?php

use App\Models\Role;
use App\Models\User;

function userWithRole(?string $role = null): User
{
    $user = User::factory()->create();

    if ($role) {
        $user->roles()->create(['name' => $role]);
    }

    return $user;
}

test('after login each role goes to its own page', function (?string $role, string $route) {
    $user = userWithRole($role);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route($route, absolute: false));
})->with([
    'klant' => [null, 'dashboard'],
    'medewerker' => [Role::MEDEWERKER, 'medewerker.dashboard'],
    'admin' => [Role::ADMIN, 'admin.dashboard'],
]);

test('medewerker and admin can open their own page', function () {
    $this->actingAs(userWithRole(Role::MEDEWERKER))->get(route('medewerker.dashboard'))->assertOk();
    $this->actingAs(userWithRole(Role::ADMIN))->get(route('admin.dashboard'))->assertOk();
});

test('klant cannot open medewerker or admin page', function () {
    $klant = userWithRole();

    $this->actingAs($klant)->get(route('medewerker.dashboard'))->assertForbidden();
    $this->actingAs($klant)->get(route('admin.dashboard'))->assertForbidden();
});

test('medewerker cannot open admin page', function () {
    $this->actingAs(userWithRole(Role::MEDEWERKER))->get(route('admin.dashboard'))->assertForbidden();
});

test('guest is sent to login', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});

test('pages know the role of the user for the sidebar', function () {
    $this->actingAs(userWithRole())->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('auth.role', 'klant'));

    $this->actingAs(userWithRole(Role::ADMIN))->get(route('admin.dashboard'))
        ->assertInertia(fn ($page) => $page->where('auth.role', 'admin'));
});
