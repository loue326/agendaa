<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class OpenMeteoService
{
    /**
     * Nombre de jours de prévision acceptés par l'API.
     */
    private const FORECAST_DAYS = 14;

    /**
     * Retourne la météo prévue pour un lieu et une date, ou null.
     *
     * @return array{location: string, country: string|null, date: string, weather_code: int, label: string, icon: string, temperature_max: float, temperature_min: float, precipitation_probability: int}|null
     */
    public function forLocationOnDate(string $location, string $date): ?array
    {
        $day = $this->parseDate($date);

        if ($day === null) {
            return null;
        }

        $today = Carbon::today();

        if ($day->lt($today) || $day->gt($today->copy()->addDays(self::FORECAST_DAYS))) {
            return null;
        }

        $place = $this->geocode($location);

        if ($place === null) {
            return null;
        }

        $cacheKey = sprintf(
            'weather:%s:%s:%s',
            $place['latitude'],
            $place['longitude'],
            $day->toDateString(),
        );

        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = Http::timeout($this->timeout())
                ->connectTimeout(2)
                ->acceptJson()
                ->get(config('services.open_meteo.forecast_url'), [
                    'latitude' => $place['latitude'],
                    'longitude' => $place['longitude'],
                    'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max',
                    'timezone' => 'auto',
                    'start_date' => $day->toDateString(),
                    'end_date' => $day->toDateString(),
                ]);
        } catch (ConnectionException) {
            return null;
        }

        if ($response->failed()) {
            return null;
        }

        $daily = $response->json('daily');

        if (! is_array($daily) || ! isset($daily['time'][0])) {
            return null;
        }

        $weatherCode = (int) ($daily['weather_code'][0] ?? 0);
        $description = $this->describe($weatherCode);

        $forecast = [
            'location' => $place['name'],
            'country' => $place['country'],
            'date' => $day->toDateString(),
            'weather_code' => $weatherCode,
            'label' => $description['label'],
            'icon' => $description['icon'],
            'temperature_max' => round((float) ($daily['temperature_2m_max'][0] ?? 0), 1),
            'temperature_min' => round((float) ($daily['temperature_2m_min'][0] ?? 0), 1),
            'precipitation_probability' => (int) ($daily['precipitation_probability_max'][0] ?? 0),
        ];

        Cache::put($cacheKey, $forecast, now()->addHours(3));

        return $forecast;
    }

    /**
     * Géocode un texte libre en coordonnées (API Open-Meteo).
     *
     * @return array{name: string, country: string|null, latitude: float, longitude: float}|null
     */
    public function geocode(string $location): ?array
    {
        $location = trim($location);

        if ($location === '') {
            return null;
        }

        $cacheKey = 'geocode:'.sha1(Str::lower($location));
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached === [] ? null : $cached;
        }

        $apiUnreachable = false;

        foreach ($this->candidateQueries($location) as $query) {
            $result = $this->queryGeocoding($query);

            if ($result['status'] === 'found') {
                Cache::put($cacheKey, $result['place'], now()->addDays(30));

                return $result['place'];
            }

            if ($result['status'] === 'error') {
                $apiUnreachable = true;
            }
        }

        // Lieu réellement introuvable : mémorise l'échec une heure.
        // API injoignable : on ne mémorise rien, pour réessayer au prochain appel.
        if (! $apiUnreachable) {
            Cache::put($cacheKey, [], now()->addHour());
        }

        return null;
    }

    /**
     * @return array{status: 'found', place: array{name: string, country: string|null, latitude: float, longitude: float}}|array{status: 'not_found'|'error', place: null}
     */
    private function queryGeocoding(string $query): array
    {
        try {
            $response = Http::timeout($this->timeout())
                ->connectTimeout(2)
                ->acceptJson()
                ->get(config('services.open_meteo.geocoding_url'), [
                    'name' => $query,
                    'count' => 1,
                    'language' => 'fr',
                    'format' => 'json',
                ]);
        } catch (ConnectionException) {
            return ['status' => 'error', 'place' => null];
        }

        if ($response->failed()) {
            return ['status' => 'error', 'place' => null];
        }

        $result = $response->json('results.0');

        if (! is_array($result) || ! isset($result['latitude'], $result['longitude'])) {
            return ['status' => 'not_found', 'place' => null];
        }

        return [
            'status' => 'found',
            'place' => [
                'name' => (string) ($result['name'] ?? $query),
                'country' => isset($result['country']) ? (string) $result['country'] : null,
                'latitude' => (float) $result['latitude'],
                'longitude' => (float) $result['longitude'],
            ],
        ];
    }

    /**
     * Essaie le texte complet puis des versions raccourcies ("ISET Sidi Bouzid" → "Sidi Bouzid").
     *
     * @return array<int, string>
     */
    private function candidateQueries(string $location): array
    {
        $words = preg_split('/\s+/', $location) ?: [];
        $candidates = [$location];

        for ($offset = 1; $offset <= 2 && count($words) > $offset; $offset++) {
            $candidates[] = implode(' ', array_slice($words, $offset));
        }

        return array_values(array_unique($candidates));
    }

    private function parseDate(string $date): ?Carbon
    {
        try {
            return Carbon::parse($date)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array{label: string, icon: string}
     */
    private function describe(int $weatherCode): array
    {
        return match (true) {
            $weatherCode === 0 => ['label' => 'Ciel dégagé', 'icon' => '☀️'],
            $weatherCode === 1 => ['label' => 'Plutôt dégagé', 'icon' => '🌤️'],
            $weatherCode === 2 => ['label' => 'Partiellement nuageux', 'icon' => '⛅'],
            $weatherCode === 3 => ['label' => 'Couvert', 'icon' => '☁️'],
            in_array($weatherCode, [45, 48], true) => ['label' => 'Brouillard', 'icon' => '🌫️'],
            in_array($weatherCode, [51, 53, 55], true) => ['label' => 'Bruine', 'icon' => '🌦️'],
            in_array($weatherCode, [56, 57, 66, 67], true) => ['label' => 'Pluie verglaçante', 'icon' => '🌧️'],
            in_array($weatherCode, [61, 63, 65], true) => ['label' => 'Pluie', 'icon' => '🌧️'],
            in_array($weatherCode, [71, 73, 75, 77, 85, 86], true) => ['label' => 'Neige', 'icon' => '🌨️'],
            in_array($weatherCode, [80, 81, 82], true) => ['label' => 'Averses', 'icon' => '🌦️'],
            in_array($weatherCode, [95, 96, 99], true) => ['label' => 'Orage', 'icon' => '⛈️'],
            default => ['label' => 'Conditions inconnues', 'icon' => '🌡️'],
        };
    }

    private function timeout(): int
    {
        return max(1, (int) config('services.open_meteo.timeout', 4));
    }
}
