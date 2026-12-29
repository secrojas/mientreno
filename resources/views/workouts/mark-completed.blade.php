<x-app-layout>
    <div class="max-w-3xl">
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-2">
                <a href="{{ route('workouts.index') }}" class="text-text-muted hover:text-text-main inline-flex items-center gap-1.5 text-sm transition-colors">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                    Volver
                </a>
            </div>
            <h1 class="font-display text-responsive-2xl mb-1">
                Marcar como Completado
            </h1>
            <p class="text-responsive-sm text-text-muted">
                {{ $workout->date->format('d/m/Y') }} · {{ $workout->type_label }}{{ $workout->isFunctional() ? '' : ' · Planificado: '.$workout->distance.'km' }}
            </p>
        </div>

        <form method="POST" action="{{ route('workouts.mark-completed', $workout) }}" class="card p-responsive grid gap-5">
            @csrf

            @include('workouts.partials.form-fields', ['mode' => 'complete', 'selectedShoeId' => $defaultShoeId])

            <!-- Botones -->
            <div class="flex flex-col sm:flex-row gap-3 mt-2">
                <button type="submit" class="btn-primary flex-1 justify-center py-3">
                    Marcar como Completado
                </button>
                <a href="{{ route('workouts.index') }}" class="btn-ghost py-3 justify-center">
                    Cancelar
                </a>
            </div>
        </form>
    </div>
</x-app-layout>
