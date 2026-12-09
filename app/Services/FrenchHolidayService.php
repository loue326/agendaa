<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class FrenchHolidayService
{
    /**
     * Retourne le jour férié correspondant à une date, ou null.
     *
     * @return array{date: string, name: string}|null
     */
    public function forDate(string $date): ?array
    {
        $day = $this->parseDate($date);

        if ($day === null) {
            return null;
        }

        $name = $this->holidaysForYear($day->year)[$day->toDateString()] ?? null;

        if (! is_string($name) || $name === '') {
            return null;
        }

        return [
            'date' => $day->toDateString(),
            'name' => $name,
        ];
    }

    /**
     * Récupère les jours fériés d'une année (API calendrier.api.gouv.fr).
     *
     * @return array<string, string>
     */
    public function holidaysForYear(int $year): array
    {
        $cacheKey = "holidays:fr:{$year}";
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = Http::timeout($this->timeout())
                ->connectTimeout(2)
                ->acceptJson()
                ->get(rtrim((string) config('services.jours_feries.base_url'), '/')."/{$year}.json");
        } catch (ConnectionException) {
            return [];
        }

        if ($response->failed()) {
            return [];
        }

        $holidays = $response->json();

        if (! is_array($holidays)) {
            return [];
        }

        /** @var array<string, string> $holidays */
        $holidays = array_filter(
            $holidays,
            fn ($name, $date) => is_string($date) && is_string($name),
            ARRAY_FILTER_USE_BOTH,
        );

        Cache::put($cacheKey, $holidays, now()->addDay());

        return $holidays;
    }

    private function parseDate(string $date): ?Carbon
    {
        try {
            return Carbon::parse($date)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function timeout(): int
    {
        return max(1, (int) config('services.jours_feries.timeout', 4));
    }
}
