@extends('layouts.app')

@section('title', 'Modifier une catégorie')

@section('content')
<h1>Modifier une catégorie</h1>
<x-form-errors />
<form action="{{ route('categories.update', $category) }}" method="POST">
    @csrf
    @method('PUT')
    <label for="nom">Nom</label>
    <input id="nom" type="text" name="nom" value="{{ old('nom', $category->nom) }}" required maxlength="255" autocomplete="off">
    @error('nom')<p class="form-error">{{ $message }}</p>@enderror
    <label for="description">Description</label>
    <textarea id="description" name="description" maxlength="5000">{{ old('description', $category->description) }}</textarea>
    @error('description')<p class="form-error">{{ $message }}</p>@enderror
    <button type="submit">Enregistrer</button>
</form>
<a href="{{ route('categories.index') }}">Annuler</a>
@endsection
