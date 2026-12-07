@extends('layouts.app')

@section('title', $category->nom)

@section('content')
<h1>{{ $category->nom }}</h1>
<p>{{ $category->description ?? 'Aucune description' }}</p>
<p>{{ $category->events_count }} événement(s) dans cette catégorie.</p>

@if($category->events->isEmpty())
    <p>Aucun événement dans cette catégorie pour le moment.</p>
@else
    <table>
        <thead><tr><th>Titre</th><th>Date</th><th>Heure</th><th>Lieu</th></tr></thead>
        <tbody>
            @foreach($category->events as $event)
                <tr>
                    <td><a href="{{ route('events.show', $event) }}">{{ $event->titre }}</a></td>
                    <td class="nowrap">{{ date('d/m/Y', strtotime($event->date)) }}</td>
                    <td class="nowrap">{{ $event->heure ?? '—' }}</td>
                    <td>{{ $event->lieu }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<a href="{{ route('categories.index') }}">Retour aux catégories</a>
@endsection
