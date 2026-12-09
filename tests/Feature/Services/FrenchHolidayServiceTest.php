<?php

use App\Services\FrenchHolidayService;
use Illuminate\Support\Facades\Http;

it('returns the holiday for a given date', function () {
    Http::fake([
        'calendrier.api.gouv.fr/*' => Http::response([
            '2026-12-25' => 'Jour de Noël',
        ]),
    ]);

    $holiday = app(FrenchHolidayService::class)->forDate('2026-12-25');

    expect($holiday)->toBe([
        'date' => '2026-12-25',
        'name' => 'Jour de Noël',
    ]);
});

it('returns null for a normal day', function () {
    Http::fake([
        'calendrier.api.gouv.fr/*' => Http::response([
            '2026-12-25' => 'Jour de Noël',
        ]),
    ]);

    expect(app(FrenchHolidayService::class)->forDate('2026-12-24'))->toBeNull();
});

it('returns null when the external api fails', function () {
    Http::fake([
        'calendrier.api.gouv.fr/*' => Http::response([], 500),
    ]);

    expect(app(FrenchHolidayService::class)->forDate('2026-12-25'))->toBeNull();
});

it('caches the holidays for a year', function () {
    Http::fake([
        'calendrier.api.gouv.fr/*' => Http::response([
            '2026-07-14' => '14 juillet',
            '2026-12-25' => 'Jour de Noël',
        ]),
    ]);

    $service = app(FrenchHolidayService::class);

    $service->forDate('2026-12-25');
    $service->forDate('2026-07-14');

    Http::assertSentCount(1);
});
