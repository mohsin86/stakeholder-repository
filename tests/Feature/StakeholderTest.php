<?php

use App\Models\Stakeholder;
use App\Models\StakeholderCategory;
use App\Models\User;

test('guest is redirected to login', function () {
    $this->get(route('stakeholders.index'))->assertRedirect(route('login'));
});

test('authenticated user can list all stakeholders across categories', function () {
    $this->actingAs(User::factory()->create());

    Stakeholder::factory()->create(['name' => 'First Person']);
    Stakeholder::factory()->create(['name' => 'Second Person']);

    $response = $this->get(route('stakeholders.index'));

    $response->assertOk();
    $response->assertSee('First Person');
    $response->assertSee('Second Person');
});

test('stakeholders can be filtered to a single category', function () {
    $this->actingAs(User::factory()->create());

    $category = StakeholderCategory::factory()->create();
    $other = StakeholderCategory::factory()->create();

    Stakeholder::factory()->create(['stakeholder_category_id' => $category->id, 'name' => 'In Category']);
    Stakeholder::factory()->create(['stakeholder_category_id' => $other->id, 'name' => 'In Other Category']);

    $response = $this->get(route('stakeholders.index', ['category' => $category->id]));

    $response->assertOk();
    $response->assertSee('In Category');
    $response->assertDontSee('In Other Category');
});

test('authenticated user can create a stakeholder', function () {
    $this->actingAs(User::factory()->create());

    $category = StakeholderCategory::factory()->create();

    $response = $this->post(route('stakeholders.store'), [
        'stakeholder_category_id' => $category->id,
        'name' => 'Jane Doe',
        'phone' => '555-0100',
        'influence_level' => 'high',
        'interest_level' => 'medium',
    ]);

    $response->assertRedirect(route('stakeholders.index'));
    $this->assertDatabaseHas('stakeholders', [
        'name' => 'Jane Doe',
        'stakeholder_category_id' => $category->id,
    ]);
});

test('creating a stakeholder requires a category, name, and phone', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('stakeholders.store'), [
        'stakeholder_category_id' => '',
        'name' => '',
        'phone' => '',
        'influence_level' => 'high',
        'interest_level' => 'medium',
    ])->assertSessionHasErrors(['stakeholder_category_id', 'name', 'phone']);
});

test('authenticated user can update a stakeholder', function () {
    $this->actingAs(User::factory()->create());

    $stakeholder = Stakeholder::factory()->create(['name' => 'Old Name']);

    $response = $this->put(route('stakeholders.update', $stakeholder), [
        'stakeholder_category_id' => $stakeholder->stakeholder_category_id,
        'name' => 'New Name',
        'phone' => $stakeholder->phone,
        'influence_level' => $stakeholder->influence_level,
        'interest_level' => $stakeholder->interest_level,
    ]);

    $response->assertRedirect(route('stakeholders.index'));
    expect($stakeholder->fresh()->name)->toBe('New Name');
});

test('authenticated user can delete a stakeholder', function () {
    $this->actingAs(User::factory()->create());

    $stakeholder = Stakeholder::factory()->create();

    $this->delete(route('stakeholders.destroy', $stakeholder))
        ->assertRedirect(route('stakeholders.index'));

    $this->assertDatabaseMissing('stakeholders', ['id' => $stakeholder->id]);
});

test('search matches by name', function () {
    $this->actingAs(User::factory()->create());

    Stakeholder::factory()->create(['name' => 'Alice Wonderland']);
    Stakeholder::factory()->create(['name' => 'Bob Builder']);

    $this->get(route('stakeholders.index', ['search' => 'Wonderland']))
        ->assertSee('Alice Wonderland')
        ->assertDontSee('Bob Builder');
});

test('search matches by organization', function () {
    $this->actingAs(User::factory()->create());

    Stakeholder::factory()->create(['name' => 'Alice', 'organization' => 'Acme Corp']);
    Stakeholder::factory()->create(['name' => 'Bob', 'organization' => 'Other Inc']);

    $this->get(route('stakeholders.index', ['search' => 'Acme']))
        ->assertSee('Alice')
        ->assertDontSee('Bob');
});

test('search matches by phone', function () {
    $this->actingAs(User::factory()->create());

    Stakeholder::factory()->create(['name' => 'Alice', 'phone' => '555-1234']);
    Stakeholder::factory()->create(['name' => 'Bob', 'phone' => '555-9999']);

    $this->get(route('stakeholders.index', ['search' => '1234']))
        ->assertSee('Alice')
        ->assertDontSee('Bob');
});

test('unrelated search term returns no results', function () {
    $this->actingAs(User::factory()->create());

    Stakeholder::factory()->create(['name' => 'Alice']);

    $this->get(route('stakeholders.index', ['search' => 'zzzznomatch']))
        ->assertDontSee('Alice');
});

test('stakeholder search endpoint matches by name', function () {
    $this->actingAs(User::factory()->create());

    $stakeholder = Stakeholder::factory()->create(['name' => 'Searchable Sam', 'phone' => '555-4321', 'email' => 'sam@example.com']);
    Stakeholder::factory()->create(['name' => 'Someone Else']);

    $response = $this->getJson(route('stakeholders.search', ['q' => 'Searchable']));

    $response->assertOk();
    $response->assertJsonFragment(['id' => $stakeholder->id, 'name' => 'Searchable Sam']);
    $response->assertJsonCount(1);
});

test('stakeholder search endpoint matches by mobile/phone', function () {
    $this->actingAs(User::factory()->create());

    $stakeholder = Stakeholder::factory()->create(['name' => 'Phone Match', 'phone' => '555-7777']);
    Stakeholder::factory()->create(['name' => 'No Match', 'phone' => '555-0000']);

    $response = $this->getJson(route('stakeholders.search', ['q' => '7777']));

    $response->assertOk();
    $response->assertJsonFragment(['id' => $stakeholder->id]);
    $response->assertJsonCount(1);
});

test('stakeholder search endpoint matches by email', function () {
    $this->actingAs(User::factory()->create());

    $stakeholder = Stakeholder::factory()->create(['name' => 'Email Match', 'email' => 'findme@example.com']);
    Stakeholder::factory()->create(['name' => 'No Match', 'email' => 'other@example.com']);

    $response = $this->getJson(route('stakeholders.search', ['q' => 'findme']));

    $response->assertOk();
    $response->assertJsonFragment(['id' => $stakeholder->id]);
    $response->assertJsonCount(1);
});

test('stakeholders index respects a whitelisted per_page', function () {
    $this->actingAs(User::factory()->create());
    Stakeholder::factory()->count(12)->create();

    $response = $this->get(route('stakeholders.index', ['per_page' => 10]));

    $response->assertOk();
    $response->assertViewHas('stakeholders', fn ($stakeholders) => $stakeholders->perPage() === 10 && $stakeholders->count() === 10);
});

test('stakeholders index ignores a non-whitelisted per_page and falls back to 15', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('stakeholders.index', ['per_page' => 3]));

    $response->assertOk();
    $response->assertViewHas('stakeholders', fn ($stakeholders) => $stakeholders->perPage() === 15);
});

test('search is case-insensitive', function () {
    $this->actingAs(User::factory()->create());

    Stakeholder::factory()->create(['name' => 'Alice Wonderland']);

    $this->get(route('stakeholders.index', ['search' => 'wONDERland']))
        ->assertSee('Alice Wonderland');
});
