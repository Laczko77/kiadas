<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to login from protected routes', function (string $route) {
    $this->get($route)->assertRedirect('/login');
})->with([
    '/dashboard',
    '/transactions',
    '/budgets',
]);

test('root redirects guests to login via dashboard', function () {
    $this->get('/')->assertRedirect('/dashboard');
});

test('login screen can be rendered', function () {
    $this->get('/login')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect('/dashboard');
});

test('users cannot authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->from('/login')->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
    $response->assertRedirect('/login');
    $response->assertSessionHasErrors('email');
});

test('register screen can be rendered', function () {
    $this->get('/register')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Auth/Register'));
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Teszt Felhasználó',
        'email' => 'teszt@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect('/dashboard');
    $this->assertDatabaseHas('users', [
        'email' => 'teszt@example.com',
        'name' => 'Teszt Felhasználó',
    ]);
});

test('authenticated users are redirected from guest pages to dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/login')->assertRedirect('/dashboard');
    $this->actingAs($user)->get('/register')->assertRedirect('/dashboard');
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/login');
});
