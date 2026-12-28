<x-app-layout title="Profesionales">
    <div x-data="{ creating: @js($errors->any()) }" class="max-w-7xl mx-auto">
        <header class="mb-8">
            <h1 class="font-display text-responsive-2xl mb-2">Salud Médica</h1>
            <p class="text-responsive-base text-text-muted">Tu agenda de profesionales: dónde atienden, cómo contactarlos y si te cubren.</p>
        </header>

        @include('medical.partials.tabs', ['active' => 'doctors'])
        @include('medical.doctors.feedback')

        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
            <form method="GET" action="{{ route('medical.doctors.index') }}" class="flex flex-wrap items-center gap-3">
                <select name="status" class="form-select w-auto" onchange="this.form.submit()" aria-label="Relación">
                    <option value="">Todos</option>
                    @foreach(\App\Enums\DoctorStatus::cases() as $option)
                        <option value="{{ $option->value }}" @selected($status === $option)>{{ $option->label() }}</option>
                    @endforeach
                </select>
                <select name="specialty" class="form-select w-auto" onchange="this.form.submit()" aria-label="Especialidad">
                    <option value="">Todas las especialidades</option>
                    @foreach($specialties as $option)
                        <option value="{{ $option }}" @selected($specialty === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <label class="flex items-center gap-2 text-sm text-text-muted">
                    <input type="checkbox" name="covered" value="1" @checked($onlyCovered) onchange="this.form.submit()"
                           class="w-4 h-4 rounded border-border-subtle text-accent-secondary">
                    Que me cubran
                </label>
            </form>

            <button type="button" @click="creating = !creating" class="btn-primary text-sm justify-center">
                <span x-text="creating ? 'Cancelar' : 'Agregar profesional'">Agregar profesional</span>
            </button>
        </div>

        <div x-show="creating" x-cloak style="display: none;" class="mb-6">
            <x-card class="border-accent-secondary/20">
                <form action="{{ route('medical.doctors.store') }}" method="POST">
                    @csrf
                    @include('medical.doctors.form', ['doctor' => null])
                    <div class="flex justify-end mt-4">
                        <button type="submit" class="btn-primary text-sm">Guardar</button>
                    </div>
                </form>
            </x-card>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @forelse($doctors as $doctor)
                <a href="{{ route('medical.doctors.show', $doctor) }}" class="card block hover:border-accent-secondary/40 transition-colors">
                    <div class="flex items-start justify-between gap-3 mb-1">
                        <span class="font-medium">{{ $doctor->name }}</span>
                        <span class="shrink-0 px-2 py-0.5 rounded-full text-xs border {{ $doctor->status->badgeClass() }}">{{ $doctor->status->label() }}</span>
                    </div>
                    <div class="text-sm text-text-muted mb-3">{{ $doctor->specialty ?: 'Sin especialidad' }}</div>

                    @forelse($doctor->locations as $location)
                        <div class="flex flex-wrap items-center justify-between gap-2 py-2 border-t border-white/5 text-xs">
                            <span class="text-text-muted">{{ $location->name }}{{ $location->address ? ' · '.$location->address : '' }}</span>
                            <span class="px-2 py-0.5 rounded-full border {{ $location->coverage->badgeClass() }}">{{ $location->coverage->label() }}</span>
                        </div>
                    @empty
                        <div class="py-2 border-t border-white/5 text-xs text-text-muted">Sin lugares de atención cargados.</div>
                    @endforelse
                </a>
            @empty
                <div class="card border-dashed border-2 border-border-subtle text-center py-10 lg:col-span-2">
                    <p class="text-text-muted text-sm">No hay profesionales para mostrar.</p>
                </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
