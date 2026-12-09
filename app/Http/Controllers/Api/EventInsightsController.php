<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\FrenchHolidayService;
use App\Services\OpenMeteoService;
use Illuminate\Http\JsonResponse;

class EventInsightsController extends Controller
{
    /**
     * GET /api/events/{event}/insights — jours fériés et météo d'un événement.
     */
    public function show(
        Event $event,
        FrenchHolidayService $holidays,
        OpenMeteoService $weather,
    ): JsonResponse {
        return response()->json([
            'data' => [
                'event_id' => $event->id,
                'holiday' => $holidays->forDate($event->date),
                'weather' => $weather->forLocationOnDate($event->lieu, $event->date),
            ],
        ]);
    }
}
