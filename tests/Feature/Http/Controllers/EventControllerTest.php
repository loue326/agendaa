<?php

use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects guests to the login page', function () {
    $this->get('/events')->assertRedirect('/login');
});

it('lists the events', function () {
    Event::factory()->create(['titre' => 'Réunion du conseil']);
    Event::factory()->create(['titre' => 'Atelier de couture']);

    $this->actingAs(User::factory()->create())
        ->get('/events')
        ->assertOk()
        ->assertSee('Réunion du conseil')
        ->assertSee('Atelier de couture');
});

it('filters the events by search term', function () {
    Event::factory()->create(['titre' => 'Réunion du conseil']);
    Event::factory()->create(['titre' => 'Atelier de couture']);

    $this->actingAs(User::factory()->create())
        ->get('/events?search=Atelier')
        ->assertOk()
        ->assertSee('Atelier de couture')
        ->assertDontSee('Réunion du conseil');
});

it('filters the events by location', function () {
    Event::factory()->create(['titre' => 'Atelier', 'lieu' => 'Salle polyvalente']);
    Event::factory()->create(['titre' => 'Réunion', 'lieu' => 'Bureau']);

    $this->actingAs(User::factory()->create())
        ->get('/events?search=polyvalente')
        ->assertOk()
        ->assertSee('Atelier')
        ->assertDontSee('Réunion');
});

it('filters the events by category', function () {
    $work = Category::factory()->create(['nom' => 'Travail']);
    $leisure = Category::factory()->create(['nom' => 'Loisirs']);
    Event::factory()->for($work)->create(['titre' => 'Point équipe']);
    Event::factory()->for($leisure)->create(['titre' => 'Match de football']);

    $this->actingAs(User::factory()->create())
        ->get('/events?category_id='.$work->id)
        ->assertOk()
        ->assertSee('Point équipe')
        ->assertDontSee('Match de football');
});

it('shows the event creation form with the categories', function () {
    $category = Category::factory()->create(['nom' => 'Travail']);

    $this->actingAs(User::factory()->create())
        ->get('/events/create')
        ->assertOk()
        ->assertSee('Travail');
});

it('stores a new event', function () {
    $category = Category::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post('/events', [
            'titre' => 'Séance de yoga',
            'description' => 'Séance au parc.',
            'date' => '2027-03-15',
            'heure' => '18:30',
            'lieu' => 'Salle 2',
            'category_id' => $category->id,
        ])
        ->assertRedirect(route('events.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('events', [
        'titre' => 'Séance de yoga',
        'date' => '2027-03-15',
        'lieu' => 'Salle 2',
        'category_id' => $category->id,
    ]);
});

it('rejects an invalid event payload', function () {
    $this->actingAs(User::factory()->create())
        ->post('/events', [])
        ->assertSessionHasErrors(['titre', 'date', 'lieu']);

    $this->assertDatabaseCount('events', 0);
});

it('shows an event with its category', function () {
    $category = Category::factory()->create(['nom' => 'Sport']);
    $event = Event::factory()->for($category)->create();

    $this->actingAs(User::factory()->create())
        ->get("/events/{$event->id}")
        ->assertOk()
        ->assertSee($event->titre)
        ->assertSee('Sport');
});

it('updates an existing event', function () {
    $event = Event::factory()->create(['titre' => 'Ancien titre']);

    $this->actingAs(User::factory()->create())
        ->put("/events/{$event->id}", [
            'titre' => 'Nouveau titre',
            'date' => $event->date,
            'lieu' => $event->lieu,
        ])
        ->assertRedirect(route('events.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('events', [
        'id' => $event->id,
        'titre' => 'Nouveau titre',
    ]);
});

it('deletes an event', function () {
    $event = Event::factory()->create();

    $this->actingAs(User::factory()->create())
        ->delete("/events/{$event->id}")
        ->assertRedirect(route('events.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('events', ['id' => $event->id]);
});
