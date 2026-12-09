@extends('layouts.app')

@section('title', 'Détails de l’événement')

@section('content')
<h1>Détails de l’événement</h1>
<dl class="event-details">
    <dt>Titre</dt><dd>{{ $event->titre }}</dd>
    <dt>Description</dt><dd>{{ $event->description ?? '-' }}</dd>
    <dt>Date</dt><dd>{{ date('d/m/Y', strtotime($event->date)) }}</dd>
    <dt>Heure</dt><dd>{{ $event->heure ?? '-' }}</dd>
    <dt>Lieu</dt><dd>{{ $event->lieu }}</dd>
    <dt>Catégorie</dt><dd>{{ $event->category?->nom ?? 'Sans catégorie' }}</dd>
</dl>

@if($holiday)
    <p class="holiday-badge">🎉 Jour férié : {{ $holiday['name'] }}</p>
@endif

@if($forecast)
    <section class="weather-card event-weather">
        <span class="weather-icon" aria-hidden="true">{{ $forecast['icon'] }}</span>
        <div>
            <strong>{{ $forecast['label'] }}</strong>
            <p>
                Prévisions du {{ date('d/m/Y', strtotime($forecast['date'])) }} :
                {{ $forecast['temperature_min'] }}°C à {{ $forecast['temperature_max'] }}°C
                · {{ $forecast['precipitation_probability'] }}% de risque de pluie
            </p>
            <small class="weather-source">{{ $forecast['location'] }} — source Open-Meteo</small>
        </div>
    </section>
@endif

<a href="{{ route('events.index') }}">Retour à la liste</a>
@endsection
