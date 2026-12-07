<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('registers a user and logs them in', function () {
    $this->post('/register', [
        'name' => 'Alice',
        'email' => 'ALICE@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'name' => 'Alice',
        'email' => 'alice@example.com',
    ]);
});

it('rejects an invalid registration payload', function () {
    $this->post('/register', [
        'name' => '',
        'email' => 'not-an-email',
        'password' => 'short',
        'password_confirmation' => 'different',
    ])->assertSessionHasErrors(['name', 'email', 'password']);

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
});

it('logs a user in with valid credentials', function () {
    $user = User::factory()->create([
        'email' => 'alice@example.com',
        'password' => 'password123',
    ]);

    $this->post('/login', [
        'email' => 'ALICE@example.com',
        'password' => 'password123',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('rejects invalid credentials', function () {
    User::factory()->create([
        'email' => 'alice@example.com',
        'password' => 'password123',
    ]);

    $this->post('/login', [
        'email' => 'alice@example.com',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('rate limits repeated failed logins', function () {
    User::factory()->create([
        'email' => 'alice@example.com',
        'password' => 'password123',
    ]);

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', [
            'email' => 'alice@example.com',
            'password' => 'wrong-password',
        ]);
    }

    $this->post('/login', [
        'email' => 'alice@example.com',
        'password' => 'password123',
    ])->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('Trop de tentatives');
    $this->assertGuest();
});

it('logs a user out', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/logout')
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('redirects authenticated users away from the login page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/login')
        ->assertRedirect(route('dashboard'));
});
