<?php

use App\Models\Category;
use App\Models\User;

test('administrators can create a category', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('categories.store'), ['name' => 'Laptops', 'code' => 'LAP'])
        ->assertRedirect(route('categories.index'));

    $this->assertDatabaseHas('categories', ['name' => 'Laptops', 'code' => 'LAP', 'is_active' => true]);
});

test('category code must be unique', function () {
    Category::factory()->create(['code' => 'LAP']);

    $this->actingAs(User::factory()->create())
        ->post(route('categories.store'), ['name' => 'Laptops', 'code' => 'LAP'])
        ->assertSessionHasErrors('code');

    $this->assertDatabaseCount('categories', 1);
});

test('removing a category only deactivates it', function () {
    $category = Category::factory()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('categories.destroy', $category))
        ->assertRedirect(route('categories.index'));

    expect($category->refresh()->is_active)->toBeFalse();
});
