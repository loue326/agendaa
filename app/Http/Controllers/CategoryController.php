<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Liste les catégories avec leur nombre d'événements.
     */
    public function index(): View
    {
        return view('categories.index', [
            'categories' => Category::withCount('events')->orderBy('nom')->get(),
        ]);
    }

    /**
     * Affiche le formulaire d'ajout d'une catégorie.
     */
    public function create(): View
    {
        return view('categories.create');
    }

    /**
     * Enregistre une nouvelle catégorie.
     */
    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        Category::create($request->validated());

        return redirect()
            ->route('categories.index')
            ->with('success', 'Catégorie ajoutée avec succès.');
    }

    /**
     * Affiche une catégorie et les événements associés.
     */
    public function show(Category $category): View
    {
        $category->load(['events' => fn ($query) => $query->orderBy('date')->orderBy('heure')])
            ->loadCount('events');

        return view('categories.show', compact('category'));
    }

    /**
     * Affiche le formulaire de modification d'une catégorie.
     */
    public function edit(Category $category): View
    {
        return view('categories.edit', compact('category'));
    }

    /**
     * Met à jour une catégorie existante.
     */
    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()
            ->route('categories.index')
            ->with('success', 'Catégorie modifiée avec succès.');
    }

    /**
     * Supprime une catégorie. Les événements associés restent sans catégorie.
     */
    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();

        return redirect()
            ->route('categories.index')
            ->with('success', 'Catégorie supprimée. Les événements associés restent sans catégorie.');
    }
}
