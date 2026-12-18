<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an employee can log in and use the returned token', function () {
    $this->freezeSecond();
    $user = User::factory()->create();

    $response = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('expires_at', now()->addMinutes(config('sanctum.expiration'))->toJSON());

    $this->withToken($response->json('token'))->getJson('/api/customers')->assertOk();
});

test('a wrong email and a wrong password return the same error', function () {
    $user = User::factory()->create();

    $wrongPassword = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong']);
    $wrongEmail = $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'password']);

    $wrongPassword->assertUnauthorized()->assertExactJson(['message' => __('auth.failed')]);
    $wrongEmail->assertUnauthorized()->assertExactJson($wrongPassword->json());
    $this->assertDatabaseEmpty('personal_access_tokens');
});

test('login requires a valid email and a password', function (array $input, array $errors) {
    $this->postJson('/api/login', $input)->assertUnprocessable()->assertOnlyJsonValidationErrors($errors);
})->with([
    'nothing' => [[], ['email', 'password']],
    'malformed email' => [['email' => 'not-an-email', 'password' => 'password'], ['email']],
    'email as an array' => [['email' => ['a@example.com'], 'password' => 'password'], ['email']],
]);

test('login is limited to 5 attempts per minute for one email, whatever its case or accents', function () {
    config(['auth.timebox_duration' => 0]); // Skip the delay that failed logins normally have.
    User::factory()->create(['email' => 'ana@example.com']);

    foreach (['ana@example.com', 'ANA@example.com', 'Ana@Example.com', 'aná@example.com', 'anA@example.com'] as $email) {
        $this->postJson('/api/login', ['email' => $email, 'password' => 'wrong'])->assertUnauthorized();
    }

    $this->postJson('/api/login', ['email' => 'aNa@example.com', 'password' => 'password'])->assertTooManyRequests();

    // Another email and another IP are not affected.
    $this->postJson('/api/login', ['email' => 'other@example.com', 'password' => 'wrong'])->assertUnauthorized();
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
        ->postJson('/api/login', ['email' => 'ana@example.com', 'password' => 'password'])->assertOk();

    $this->travel(61)->seconds();
    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
        ->postJson('/api/login', ['email' => 'ana@example.com', 'password' => 'password'])->assertOk();
});

test('login is limited to 20 attempts per minute for one IP across all emails', function () {
    config(['auth.timebox_duration' => 0]);

    foreach (range(1, 20) as $i) {
        $this->postJson('/api/login', ['email' => "user{$i}@example.com", 'password' => 'wrong'])->assertUnauthorized();
    }

    $this->postJson('/api/login', ['email' => 'user21@example.com', 'password' => 'wrong'])->assertTooManyRequests();

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
        ->postJson('/api/login', ['email' => 'user21@example.com', 'password' => 'wrong'])->assertUnauthorized();
});
