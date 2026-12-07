<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class EventController extends Controller
{
    /**
     * GET /api/events — liste paginée, avec recherche et filtre catégorie.
     *
     * Paramètres optionnels : ?search=...&category_id=...&per_page=...&page=...
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $events = Event::query()
            ->with('category')
            ->search($filters['search'] ?? null)
            ->when($filters['category_id'] ?? null, fn ($query, $categoryId) => $query->where('category_id', (int) $categoryId))
            ->orderBy('date')
            ->orderBy('heure')
            ->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 5))
            ->withQueryString();

        return response()->json($events);
    }

    /**
     * GET /api/events/{event} — détails d'un événement.
     */
    public function show(Event $event): JsonResponse
    {
        return response()->json(['data' => $event->loadMissing('category')]);
    }

    /**
     * POST /api/events — crée un événement (répond 201 + Location).
     */
    public function store(StoreEventRequest $request): JsonResponse
    {
        $event = Event::create($request->validated());

        return response()
            ->json(['data' => $event->loadMissing('category')], 201)
            ->header('Location', route('api.events.show', $event));
    }

    /**
     * PUT/PATCH /api/events/{event} — modifie un événement.
     */
    public function update(UpdateEventRequest $request, Event $event): JsonResponse
    {
        $event->update($request->validated());

        return response()->json(['data' => $event->loadMissing('category')]);
    }

    /**
     * DELETE /api/events/{event} — supprime un événement (répond 204).
     */
    public function destroy(Event $event): Response
    {
        $event->delete();

        return response()->noContent();
    }
}
