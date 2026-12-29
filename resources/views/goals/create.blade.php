<x-app-layout>
    <div class="mb-6">
        <a href="{{ businessRoute('metas.index') }}" class="inline-flex items-center gap-1.5 text-sm text-text-muted hover:text-text-main transition-colors">
            ← Volver
        </a>
    </div>

    <h1 class="font-display text-responsive-2xl mb-2">
        Nuevo Objetivo
    </h1>
    <p class="text-responsive-sm text-text-muted mb-6">
        Define una nueva meta de constancia.
    </p>

    <form method="POST" action="{{ route('goals.store') }}">
        @csrf

        @include('goals.partials.form-fields')

        <button type="submit" class="btn-primary w-full justify-center min-h-touch mt-6">
            Crear Objetivo
        </button>
    </form>
</x-app-layout>
