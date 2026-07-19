<?php

use App\Models\StakeholderCategory;
use App\Models\User;

test('guest is redirected to login', function () {
    $this->get(route('stakeholder-categories.index'))->assertRedirect(route('login'));
});

test('authenticated user can list categories', function () {
    $this->actingAs(User::factory()->create());

    StakeholderCategory::factory()->count(3)->create();

    $this->get(route('stakeholder-categories.index'))->assertOk();
});

test('authenticated user can create a category', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->post(route('stakeholder-categories.store'), [
        'name' => 'Vendors',
        'description' => 'Suppliers and contractors',
    ]);

    $response->assertRedirect(route('stakeholder-categories.index'));
    $this->assertDatabaseHas('stakeholder_categories', ['name' => 'Vendors']);
});

test('creating a category requires a name', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('stakeholder-categories.store'), ['name' => ''])
        ->assertSessionHasErrors('name');
});

test('authenticated user can update a category', function () {
    $this->actingAs(User::factory()->create());

    $category = StakeholderCategory::factory()->create(['name' => 'Old Name']);

    $this->put(route('stakeholder-categories.update', $category), [
        'name' => 'New Name',
        'description' => null,
    ])->assertRedirect(route('stakeholder-categories.index'));

    expect($category->fresh()->name)->toBe('New Name');
});

test('authenticated user can delete a category', function () {
    $this->actingAs(User::factory()->create());

    $category = StakeholderCategory::factory()->create();

    $this->delete(route('stakeholder-categories.destroy', $category))
        ->assertRedirect(route('stakeholder-categories.index'));

    $this->assertDatabaseMissing('stakeholder_categories', ['id' => $category->id]);
});
