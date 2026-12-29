<x-app-layout>
    <div class="mb-6">
        <a href="{{ businessRoute('metas.index') }}" class="inline-flex items-center gap-1.5 text-sm text-text-muted hover:text-text-main transition-colors">
            ← Volver
        </a>
    </div>

    <h1 class="font-display text-responsive-2xl mb-2">
        Nueva Carrera
    </h1>
    <p class="text-responsive-sm text-text-muted mb-6">
        Registra una carrera próxima o pasada.
    </p>

    <form method="POST" action="{{ route('races.store') }}">
        @csrf

        @include('races.partials.form-fields')

        <button type="submit" class="btn-primary w-full justify-center min-h-touch mt-6">
            Crear Carrera
        </button>
    </form>
</x-app-layout>
