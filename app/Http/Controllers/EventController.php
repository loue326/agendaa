<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Category;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * Affiche la liste paginée des événements, avec recherche et filtre.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->integer('category_id') ?: null;

        $events = Event::query()
            ->with('category')
            ->search($search)
            ->when($categoryId, fn ($query, int $categoryId) => $query->where('category_id', $categoryId))
            ->orderBy('date')
            ->orderBy('heure')
            ->orderBy('id')
            ->paginate(5)
            ->withQueryString();

        return view('events.index', [
            'events' => $events,
            'categories' => Category::orderBy('nom')->get(),
            'search' => $search,
            'totalEvents' => Event::count(),
            'upcomingEvents' => Event::upcoming()->count(),
        ]);
    }

    /**
     * Affiche les statistiques du tableau de bord.
     */
    public function dashboard(): View
    {
        return view('events.dashboard', [
            'totalEvents' => Event::count(),
            'totalCategories' => Category::count(),
            'upcomingEvents' => Event::upcoming()->count(),
        ]);
    }

    /**
     * Affiche le formulaire d'ajout d'un événement.
     */
    public function create(): View
    {
        return view('events.create', [
            'categories' => Category::orderBy('nom')->get(),
        ]);
    }

    /**
     * Enregistre un nouvel événement.
     */
    public function store(StoreEventRequest $request): RedirectResponse
    {
        Event::create($request->validated());

        return redirect()
            ->route('events.index')
            ->with('success', 'Événement ajouté avec succès !');
    }

    /**
     * Affiche le détail d'un événement.
     */
    public function show(Event $event): View
    {
        $event->loadMissing('category');

        return view('events.show', compact('event'));
    }

    /**
     * Affiche le formulaire de modification d'un événement.
     */
    public function edit(Event $event): View
    {
        return view('events.edit', [
            'event' => $event,
            'categories' => Category::orderBy('nom')->get(),
        ]);
    }

    /**
     * Met à jour un événement existant.
     */
    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        $event->update($request->validated());

        return redirect()
            ->route('events.index')
            ->with('success', 'Événement modifié avec succès !');
    }

    /**
     * Supprime un événement.
     */
    public function destroy(Event $event): RedirectResponse
    {
        $event->delete();

        return redirect()
            ->route('events.index')
            ->with('success', 'Événement supprimé avec succès !');
    }
}
