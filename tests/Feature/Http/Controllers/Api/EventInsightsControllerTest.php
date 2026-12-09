<?php

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('returns 401 when the request is not authenticated', function () {
    $event = Event::factory()->create();

    $this->getJson("/api/events/{$event->id}/insights")->assertUnauthorized();
});

it('returns holiday and weather insights for an event', function () {
    $date = now()->addDays(2)->toDateString();

    Http::fake([
        'geocoding-api.open-meteo.com/*' => Http::response([
            'results' => [[
                'name' => 'Paris',
                'country' => 'France',
                'latitude' => 48.8534,
                'longitude' => 2.3488,
            ]],
        ]),
        'api.open-meteo.com/*' => Http::response([
            'daily' => [
                'time' => [$date],
                'weather_code' => [0],
                'temperature_2m_max' => [22.5],
                'temperature_2m_min' => [12.0],
                'precipitation_probability_max' => [5],
            ],
        ]),
        'calendrier.api.gouv.fr/*' => Http::response([
            $date => 'Jour férié de test',
        ]),
    ]);

    $event = Event::factory()->create([
        'lieu' => 'Paris',
        'date' => $date,
    ]);

    $this->actingAs(User::factory()->create())
        ->getJson("/api/events/{$event->id}/insights")
        ->assertOk()
        ->assertJsonPath('data.event_id', $event->id)
        ->assertJsonPath('data.holiday.name', 'Jour férié de test')
        ->assertJsonPath('data.weather.location', 'Paris')
        ->assertJsonPath('data.weather.label', 'Ciel dégagé')
        ->assertJsonPath('data.weather.temperature_max', 22.5);
});

it('returns null insights when the external apis fail', function () {
    Http::fake([
        'geocoding-api.open-meteo.com/*' => Http::response([], 500),
        'api.open-meteo.com/*' => Http::response([], 500),
        'calendrier.api.gouv.fr/*' => Http::response([], 500),
    ]);

    $event = Event::factory()->create();

    $this->actingAs(User::factory()->create())
        ->getJson("/api/events/{$event->id}/insights")
        ->assertOk()
        ->assertJsonPath('data.holiday', null)
        ->assertJsonPath('data.weather', null);
});
