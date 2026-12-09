<?php

use App\Services\OpenMeteoService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('returns a forecast for a recognized city', function () {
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
                'weather_code' => [3],
                'temperature_2m_max' => [8.4],
                'temperature_2m_min' => [2.1],
                'precipitation_probability_max' => [40],
            ],
        ]),
    ]);

    $forecast = app(OpenMeteoService::class)->forLocationOnDate('Paris', $date);

    expect($forecast)->toMatchArray([
        'location' => 'Paris',
        'country' => 'France',
        'date' => $date,
        'weather_code' => 3,
        'label' => 'Couvert',
        'icon' => '☁️',
        'temperature_max' => 8.4,
        'temperature_min' => 2.1,
        'precipitation_probability' => 40,
    ]);
});

it('falls back to a shorter location query', function () {
    $date = now()->addDays(2)->toDateString();

    Http::fake(function (Request $request) use ($date) {
        if (str_contains($request->url(), 'geocoding-api.open-meteo.com')) {
            $query = [];
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return ($query['name'] ?? null) === 'Sidi Bouzid'
                ? Http::response(['results' => [[
                    'name' => 'Sidi Bouzid',
                    'country' => 'Tunisie',
                    'latitude' => 35.03823,
                    'longitude' => 9.48494,
                ]]])
                : Http::response(['results' => []]);
        }

        return Http::response([
            'daily' => [
                'time' => [$date],
                'weather_code' => [0],
                'temperature_2m_max' => [22],
                'temperature_2m_min' => [12],
                'precipitation_probability_max' => [5],
            ],
        ]);
    });

    $forecast = app(OpenMeteoService::class)->forLocationOnDate('ISET Sidi Bouzid', $date);

    expect($forecast['location'] ?? null)->toBe('Sidi Bouzid');
});

it('returns null for a date outside the forecast window', function () {
    Http::fake();

    $forecast = app(OpenMeteoService::class)->forLocationOnDate('Paris', now()->addDays(30)->toDateString());

    expect($forecast)->toBeNull();
    Http::assertNothingSent();
});

it('returns null when the location cannot be found', function () {
    Http::fake([
        'geocoding-api.open-meteo.com/*' => Http::response(['results' => []]),
    ]);

    $forecast = app(OpenMeteoService::class)->forLocationOnDate('Salle inconnue', now()->addDay()->toDateString());

    expect($forecast)->toBeNull();
});

it('does not cache the failure when the geocoding api is unreachable', function () {
    Http::fake([
        'geocoding-api.open-meteo.com/*' => Http::response([], 500),
    ]);

    $weather = app(OpenMeteoService::class);

    $weather->geocode('Paris');
    $weather->geocode('Paris');

    // L'API est en panne : on doit réessayer au lieu de mémoriser un échec.
    Http::assertSentCount(2);
});

it('returns null when the forecast api fails', function () {
    $date = now()->addDay()->toDateString();

    Http::fake([
        'geocoding-api.open-meteo.com/*' => Http::response([
            'results' => [[
                'name' => 'Paris',
                'country' => 'France',
                'latitude' => 48.8534,
                'longitude' => 2.3488,
            ]],
        ]),
        'api.open-meteo.com/*' => Http::response([], 500),
    ]);

    expect(app(OpenMeteoService::class)->forLocationOnDate('Paris', $date))->toBeNull();
});
