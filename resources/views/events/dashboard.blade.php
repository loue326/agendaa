@extends('layouts.app')

@section('title', 'Tableau de bord')

@section('content')
<h1>Tableau de bord</h1>
<section class="stats dashboard-stats">
    <article><h2>Total événements</h2><p data-stat="total_events">{{ $totalEvents }}</p></article>
    <article><h2>Total catégories</h2><p data-stat="total_categories">{{ $totalCategories }}</p></article>
    <article><h2>Événements à venir</h2><p data-stat="upcoming_events">{{ $upcomingEvents }}</p></article>
</section>

@if($nextEvent)
    <section class="next-event-card">
        <div class="next-event-main">
            <p class="eyebrow">Prochain événement</p>
            <h2>{{ $nextEvent->titre }}</h2>
            <p class="next-event-meta">
                {{ date('d/m/Y', strtotime($nextEvent->date)) }}@if($nextEvent->heure) à {{ $nextEvent->heure }}@endif
                · {{ $nextEvent->lieu }}@if($nextEvent->category) · {{ $nextEvent->category->nom }}@endif
            </p>
            @if($nextEventHoliday)
                <p class="holiday-badge">🎉 Jour férié : {{ $nextEventHoliday['name'] }}</p>
            @endif
            <p class="next-event-link"><a href="{{ route('events.show', $nextEvent) }}">Voir le détail</a></p>
        </div>

        @if($nextEventForecast)
            <div class="weather-card">
                <span class="weather-icon" aria-hidden="true">{{ $nextEventForecast['icon'] }}</span>
                <div>
                    <strong>{{ $nextEventForecast['label'] }}</strong>
                    <p>{{ $nextEventForecast['temperature_min'] }}°C à {{ $nextEventForecast['temperature_max'] }}°C · {{ $nextEventForecast['precipitation_probability'] }}% de pluie</p>
                    <small>Météo Open-Meteo · {{ $nextEventForecast['location'] }}</small>
                </div>
            </div>
        @endif
    </section>
@endif

<p class="page-actions">
    <button type="button" id="refresh-stats" data-api-url="{{ route('api.stats') }}">Recharger via l'API</button>
    <span id="stats-status" class="api-status" role="status" aria-live="polite"></span>
</p>
<a class="button-link" href="{{ route('events.index') }}">Voir les événements</a>
@endsection

@push('scripts')
<script>
(() => {
    const button = document.getElementById('refresh-stats');
    const status = document.getElementById('stats-status');
    const statsUrl = button.dataset.apiUrl;

    // Charge les statistiques via l'API GET /api/stats et met à jour les cartes.
    async function loadStats() {
        status.classList.remove('is-error');
        status.textContent = 'Chargement via l’API GET /api/stats.';

        try {
            const result = await apiClient.get(statsUrl);
            if (!result) return; // 401 : déjà redirigé vers /login par apiClient.

            Object.entries(result.data).forEach(([key, value]) => {
                const cell = document.querySelector(`[data-stat="${key}"]`);
                if (cell) cell.textContent = value;
            });

            status.textContent = `✓ Actualisé via l’API — ${new Date().toLocaleTimeString('fr-FR')}`;
        } catch (error) {
            status.textContent = `Erreur API : ${error.message}`;
            status.classList.add('is-error');
        }
    }

    button.addEventListener('click', loadStats);

    loadStats();
})();
</script>
@endpush
