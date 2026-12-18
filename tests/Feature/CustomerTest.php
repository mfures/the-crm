<?php

use App\Models\Customer;
use App\Models\User;
use App\Profile\ProfileSections;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    Sanctum::actingAs(User::factory()->create());
});

test('a customer can be created', function () {
    $input = ['name' => 'Ana Horvat', 'email' => 'ana@example.com', 'phone' => '+385 91 555 0101'];

    $this->postJson('/api/customers', $input)->assertCreated()->assertJson(['data' => $input]);

    $this->assertDatabaseHas('customers', $input);
});

test('the phone is optional', function () {
    $this->postJson('/api/customers', ['name' => 'Ana Horvat', 'email' => 'ana@example.com'])
        ->assertCreated()
        ->assertJsonPath('data.phone', null);
});

test('a customer can be viewed', function () {
    $this->app->instance(ProfileSections::class, new ProfileSections([]));
    $customer = Customer::factory()->create();

    $this->getJson("/api/customers/{$customer->id}")->assertOk()->assertExactJson(['data' => [
        'id' => $customer->id,
        'name' => $customer->name,
        'email' => $customer->email,
        'phone' => $customer->phone,
        'created_at' => $customer->created_at->toJSON(),
        'updated_at' => $customer->updated_at->toJSON(),
        'modules' => [],
    ]]);
});

test('an unknown customer returns 404', function () {
    $this->getJson('/api/customers/999999')->assertNotFound();
});

test('a customer can be edited and keep their own email', function () {
    $customer = Customer::factory()->create(['email' => 'ana@example.com']);
    $input = ['name' => 'Ana Novak', 'email' => 'ana@example.com', 'phone' => null];

    $this->putJson("/api/customers/{$customer->id}", $input)->assertOk()->assertJson(['data' => $input]);

    $this->assertDatabaseHas('customers', ['id' => $customer->id, ...$input]);
});

test('fields that are not sent in an edit stay unchanged', function () {
    $customer = Customer::factory()->create(['name' => 'Ana Horvat', 'email' => 'ana@example.com']);

    $this->patchJson("/api/customers/{$customer->id}", ['phone' => '123'])->assertOk();

    $this->assertDatabaseHas('customers', ['name' => 'Ana Horvat', 'email' => 'ana@example.com', 'phone' => '123']);
});

test('invalid customer data is rejected on create', function (array $input, array $errors) {
    $this->postJson('/api/customers', $input)->assertUnprocessable()->assertOnlyJsonValidationErrors($errors);

    $this->assertDatabaseEmpty('customers');
})->with([
    'nothing' => [[], ['name', 'email']],
    'malformed email' => [['name' => 'Ana', 'email' => 'not-an-email'], ['email']],
    'too long' => [
        ['name' => str_repeat('a', 256), 'email' => 'ana@example.com', 'phone' => str_repeat('1', 51)],
        ['name', 'phone'],
    ],
]);

test('name and email cannot be emptied on edit', function () {
    $customer = Customer::factory()->create();

    $this->patchJson("/api/customers/{$customer->id}", ['name' => '', 'email' => ''])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors(['name', 'email']);
});

test('an email that belongs to another customer is rejected, whatever its case', function () {
    Customer::factory()->create(['email' => 'taken@example.com']);
    $customer = Customer::factory()->create();

    $this->postJson('/api/customers', ['name' => 'Ana', 'email' => 'TAKEN@example.com'])
        ->assertUnprocessable()->assertOnlyJsonValidationErrors('email');
    $this->patchJson("/api/customers/{$customer->id}", ['email' => 'taken@example.com'])
        ->assertUnprocessable()->assertOnlyJsonValidationErrors('email');
});

test('customers can be searched by part of the name, email or phone', function (string $search) {
    Customer::factory()->create(['name' => 'Ana Horvat', 'email' => 'first@crm.test', 'phone' => '+385 91 777']);
    Customer::factory()->create(['name' => 'Marko Novak', 'email' => 'second@example.com', 'phone' => null]);

    $this->getJson('/api/customers?'.http_build_query(['search' => $search]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Ana Horvat');
})->with(['name' => 'horv', 'email' => 'crm.test', 'phone' => '91 777']);

test('wildcard characters in a search match literally', function (string $character) {
    Customer::factory()->create(['name' => "Match {$character} here"]);
    Customer::factory()->create(['name' => 'Plain name', 'email' => 'plain@example.com']);

    $this->getJson('/api/customers?'.http_build_query(['search' => $character]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', "Match {$character} here");
})->with(['%', '_', '\\']);

test('an empty search returns everyone', function () {
    Customer::factory()->count(2)->create();

    $this->getJson('/api/customers?search=')->assertOk()->assertJsonCount(2, 'data');
});

test('the list is paginated and page links keep the search', function () {
    Customer::factory()->count(16)->create(['name' => 'Ana Horvat']);
    Customer::factory()->create(['name' => 'Marko Novak', 'email' => 'marko@example.com']);

    $first = $this->getJson('/api/customers?search=horvat')
        ->assertOk()
        ->assertJsonCount(15, 'data')
        ->assertJsonPath('meta.total', 16);

    expect($first->json('links.next'))->toContain('search=horvat');

    $second = $this->getJson($first->json('links.next'))->assertOk()->assertJsonCount(1, 'data');

    expect($first->json('data.*.id'))->not->toContain($second->json('data.0.id'));
});

test('a customer cannot be deleted', function () {
    $customer = Customer::factory()->create();

    $this->deleteJson("/api/customers/{$customer->id}")->assertMethodNotAllowed();

    $this->assertModelExists($customer);
});
