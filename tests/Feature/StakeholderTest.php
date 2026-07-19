<?php

use App\Models\Stakeholder;
use App\Models\StakeholderCategory;
use App\Models\User;

test('guest is redirected to login', function () {
    $category = StakeholderCategory::factory()->create();

    $this->get(route('stakeholder-categories.stakeholders.index', $category))
        ->assertRedirect(route('login'));
});

test('authenticated user can list stakeholders scoped to a category', function () {
    $this->actingAs(User::factory()->create());

    $category = StakeholderCategory::factory()->create();
    $other = StakeholderCategory::factory()->create();

    $inCategory = Stakeholder::factory()->create(['stakeholder_category_id' => $category->id, 'name' => 'In Category']);
    Stakeholder::factory()->create(['stakeholder_category_id' => $other->id, 'name' => 'In Other Category']);

    $response = $this->get(route('stakeholder-categories.stakeholders.index', $category));

    $response->assertOk();
    $response->assertSee('In Category');
    $response->assertDontSee('In Other Category');
});

test('authenticated user can create a stakeholder', function () {
    $this->actingAs(User::factory()->create());

    $category = StakeholderCategory::factory()->create();

    $response = $this->post(route('stakeholder-categories.stakeholders.store', $category), [
        'name' => 'Jane Doe',
        'phone' => '555-0100',
        'influence_level' => 'high',
        'interest_level' => 'medium',
    ]);

    $response->assertRedirect(route('stakeholder-categories.stakeholders.index', $category));
    $this->assertDatabaseHas('stakeholders', [
        'name' => 'Jane Doe',
        'stakeholder_category_id' => $category->id,
    ]);
});

test('creating a stakeholder requires name and phone', function () {
    $this->actingAs(User::factory()->create());

    $category = StakeholderCategory::factory()->create();

    $this->post(route('stakeholder-categories.stakeholders.store', $category), [
        'name' => '',
        'phone' => '',
        'influence_level' => 'high',
        'interest_level' => 'medium',
    ])->assertSessionHasErrors(['name', 'phone']);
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

    $response->assertRedirect(route('stakeholder-categories.stakeholders.index', $stakeholder->stakeholder_category_id));
    expect($stakeholder->fresh()->name)->toBe('New Name');
});

test('authenticated user can delete a stakeholder', function () {
    $this->actingAs(User::factory()->create());

    $stakeholder = Stakeholder::factory()->create();

    $this->delete(route('stakeholders.destroy', $stakeholder))
        ->assertRedirect(route('stakeholder-categories.stakeholders.index', $stakeholder->stakeholder_category_id));

    $this->assertDatabaseMissing('stakeholders', ['id' => $stakeholder->id]);
});

test('search matches by name', function () {
    $this->actingAs(User::factory()->create());

    $category = StakeholderCategory::factory()->create();
    Stakeholder::factory()->create(['stakeholder_category_id' => $category->id, 'name' => 'Alice Wonderland']);
    Stakeholder::factory()->create(['stakeholder_category_id' => $category->id, 'name' => 'Bob Builder']);

    $this->get(route('stakeholder-categories.stakeholders.index', $category).'?search=Wonderland')
        ->assertSee('Alice Wonderland')
        ->assertDontSee('Bob Builder');
});

test('search matches by organization', function () {
    $this->actingAs(User::factory()->create());

    $category = StakeholderCategory::factory()->create();
    Stakeholder::factory()->create(['stakeholder_category_id' => $category->id, 'name' => 'Alice', 'organization' => 'Acme Corp']);
    Stakeholder::factory()->create(['stakeholder_category_id' => $category->id, 'name' => 'Bob', 'organization' => 'Other Inc']);

    $this->get(route('stakeholder-categories.stakeholders.index', $category).'?search=Acme')
        ->assertSee('Alice')
        ->assertDontSee('Bob');
});

test('search matches by phone', function () {
    $this->actingAs(User::factory()->create());

    $category = StakeholderCategory::factory()->create();
    Stakeholder::factory()->create(['stakeholder_category_id' => $category->id, 'name' => 'Alice', 'phone' => '555-1234']);
    Stakeholder::factory()->create(['stakeholder_category_id' => $category->id, 'name' => 'Bob', 'phone' => '555-9999']);

    $this->get(route('stakeholder-categories.stakeholders.index', $category).'?search=1234')
        ->assertSee('Alice')
        ->assertDontSee('Bob');
});

test('unrelated search term returns no results', function () {
    $this->actingAs(User::factory()->create());

    $category = StakeholderCategory::factory()->create();
    Stakeholder::factory()->create(['stakeholder_category_id' => $category->id, 'name' => 'Alice']);

    $this->get(route('stakeholder-categories.stakeholders.index', $category).'?search=zzzznomatch')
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
