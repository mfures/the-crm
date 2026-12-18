<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

test('every API route except login returns a JSON 401 without a token or an Accept header', function () {
    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'api/') && $route->uri() !== 'api/login');

    expect($routes)->not->toBeEmpty();

    foreach ($routes as $route) {
        foreach ($route->methods() as $method) {
            $response = $this->call($method, str_replace('{customer}', '1', $route->uri()));

            expect($response->status())->toBe(401, "{$method} {$route->uri()}");
            $response->assertHeader('Content-Type', 'application/json');
        }
    }
});

test('API errors are JSON without an Accept header', function () {
    $this->get('/api/no-such-route')->assertNotFound()->assertJsonStructure(['message']);
    $this->post('/api/login')->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
});

test('a token stops working when it expires', function () {
    $user = User::factory()->create();
    $token = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->json('token');

    $this->travel(config('sanctum.expiration') - 1)->minutes();
    $this->withToken($token)->getJson('/api/customers')->assertOk();

    // The guard remembers the user between requests in one test. Reset it, or the old user
    // would still be logged in and hide a token that no longer works.
    Auth::forgetGuards();

    $this->travel(2)->minutes();
    $this->withToken($token)->getJson('/api/customers')->assertUnauthorized();
});

test('logout revokes only the current token', function () {
    $user = User::factory()->create();
    $laptop = $user->createToken('laptop')->plainTextToken;
    $phone = $user->createToken('phone')->plainTextToken;

    $this->withToken($laptop)->postJson('/api/logout')->assertNoContent();

    Auth::forgetGuards();
    $this->withToken($laptop)->getJson('/api/customers')->assertUnauthorized();

    Auth::forgetGuards();
    $this->withToken($phone)->getJson('/api/customers')->assertOk();
});
