<?php

use App\Models\Customer;
use App\Models\User;
use App\Profile\ProfileSections;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Fixtures\FakeModule\FakeProfileSection;

uses(RefreshDatabase::class);

beforeEach(function () {
    Sanctum::actingAs(User::factory()->create());
});

test('modules is an empty JSON object when there are no sections', function () {
    // Set explicitly, so the result does not depend on which modules are installed.
    $this->app->instance(ProfileSections::class, new ProfileSections([]));
    $customer = Customer::factory()->create();

    $response = $this->getJson("/api/customers/{$customer->id}")->assertOk();

    // Checked in the raw body, because decoded JSON shows {} and [] as the same empty array.
    expect($response->getContent())->toContain('"modules":{}');
});

test('two sections with the same key throw an exception that names both', function () {
    $sections = new ProfileSections([new FakeProfileSection, new FakeProfileSection]);

    $sections->dataFor(Customer::factory()->create());
})->throws(LogicException::class, sprintf(
    'Profile section key "fake" is used by both %s and %s.', FakeProfileSection::class, FakeProfileSection::class,
));

test('list, create and edit responses have no modules', function () {
    $customer = Customer::factory()->create();

    $this->getJson('/api/customers')->assertOk()->assertJsonMissingPath('data.0.modules');
    $this->postJson('/api/customers', ['name' => 'Ana', 'email' => 'ana@example.com'])
        ->assertCreated()->assertJsonMissingPath('data.modules');
    $this->patchJson("/api/customers/{$customer->id}", ['name' => 'Ana'])
        ->assertOk()->assertJsonMissingPath('data.modules');
});
