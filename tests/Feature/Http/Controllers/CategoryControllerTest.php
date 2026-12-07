<?php

use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects guests to the login page', function () {
    $this->get('/categories')->assertRedirect('/login');
});

it('lists the categories with their event counts', function () {
    $sport = Category::factory()->create(['nom' => 'Sport']);
    Event::factory()->count(2)->for($sport)->create();

    $this->actingAs(User::factory()->create())
        ->get('/categories')
        ->assertOk()
        ->assertSee('Sport')
        ->assertSee('2');
});

it('stores a new category', function () {
    $this->actingAs(User::factory()->create())
        ->post('/categories', [
            'nom' => 'Culture',
            'description' => 'Sorties culturelles.',
        ])
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('categories', ['nom' => 'Culture']);
});

it('rejects a duplicate category name', function () {
    Category::factory()->create(['nom' => 'Sport']);

    $this->actingAs(User::factory()->create())
        ->post('/categories', ['nom' => 'Sport'])
        ->assertSessionHasErrors('nom');

    $this->assertDatabaseCount('categories', 1);
});

it('allows a category to keep its own name when updating', function () {
    $category = Category::factory()->create(['nom' => 'Sport']);

    $this->actingAs(User::factory()->create())
        ->put("/categories/{$category->id}", [
            'nom' => 'Sport',
            'description' => 'Description mise à jour.',
        ])
        ->assertRedirect(route('categories.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'description' => 'Description mise à jour.',
    ]);
});

it('rejects another existing name when updating', function () {
    Category::factory()->create(['nom' => 'Sport']);
    $category = Category::factory()->create(['nom' => 'Culture']);

    $this->actingAs(User::factory()->create())
        ->put("/categories/{$category->id}", ['nom' => 'Sport'])
        ->assertSessionHasErrors('nom');
});

it('shows a category with its events', function () {
    $category = Category::factory()->create(['nom' => 'Sport']);
    $event = Event::factory()->for($category)->create(['titre' => 'Match de football']);

    $this->actingAs(User::factory()->create())
        ->get("/categories/{$category->id}")
        ->assertOk()
        ->assertSee('Sport')
        ->assertSee($event->titre);
});

it('deletes a category without deleting its events', function () {
    $category = Category::factory()->create();
    $event = Event::factory()->for($category)->create();

    $this->actingAs(User::factory()->create())
        ->delete("/categories/{$category->id}")
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    $this->assertDatabaseHas('events', ['id' => $event->id, 'category_id' => null]);
});
