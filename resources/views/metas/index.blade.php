<x-app-layout>
    <div class="mb-6">
        <h1 class="font-display text-responsive-2xl mb-1">
            Metas
        </h1>
        <p class="text-responsive-sm text-text-muted">
            Tus carreras y tus objetivos de constancia.
        </p>
    </div>

    @if (session('success'))
        <div class="px-4 py-3 bg-accent-secondary/10 border border-accent-secondary/30 rounded-btn text-sm text-accent-secondary mb-4">
            {{ session('success') }}
        </div>
    @endif

    <section class="mb-8">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-4">
            <h2 class="font-display text-xl">Carreras</h2>
            <a href="{{ route('races.create') }}" class="btn-primary w-full sm:w-auto justify-center min-h-touch">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                    <path d="M12 5v14M5 12h14"/>
                </svg>
                Nueva Carrera
            </a>
        </div>

        <!-- Próximas carreras -->
        @if($upcomingRaces->count() > 0)
            <x-card title="Próximas Carreras" :subtitle="$upcomingRaces->count() . ' carrera(s)'" class="mb-6">
                <div class="grid gap-3">
                    @foreach($upcomingRaces as $race)
                        <div class="p-4 rounded-card bg-bg-sidebar border border-border-subtle">
                            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                                <div class="flex-1 min-w-0">
                                    <div class="text-lg font-semibold mb-1">{{ $race->name }}</div>
                                    <div class="text-sm text-text-muted">
                                        <span class="font-mono">{{ $race->distance_label }}</span>
                                        @if($race->location)
                                            · {{ $race->location }}
                                        @endif
                                        · {{ $race->date->format('d/m/Y') }}
                                        · <span class="text-accent-secondary">{{ $race->days_until === 0 ? 'hoy' : 'en '.$race->days_until.' días' }}</span>
                                    </div>
                                    @if($race->target_time)
                                        <div class="text-xs text-text-muted mt-1">
                                            Objetivo: <span class="font-mono">{{ $race->formatted_target_time }}</span>
                                        </div>
                                    @endif
                                </div>
                                <a href="{{ route('races.edit', $race) }}"
                                   class="btn-ghost justify-center min-h-touch text-sm">
                                    Editar
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-card>
        @endif

        <!-- Carreras pasadas -->
        <x-card title="Carreras Pasadas" :subtitle="$pastRaces->total() . ' carrera(s)'">
            @if($pastRaces->count() > 0)
                <!-- Desktop: tabla horizontal -->
                <div class="hidden md:grid gap-2">
                    @foreach($pastRaces as $race)
                        <div class="grid grid-cols-[100px_1fr_150px_120px] gap-4 items-center p-3 border-b border-bg-main last:border-0">
                            <div class="font-mono text-text-muted text-sm">
                                {{ $race->date->format('d/m/Y') }}
                            </div>
                            <div>
                                <div class="font-medium">{{ $race->name }}</div>
                                <div class="text-xs text-text-muted">
                                    {{ $race->distance_label }}
                                    @if($race->status !== 'completed')
                                        · {{ $race->status_label }}
                                    @endif
                                    @if($race->location)
                                        · {{ $race->location }}
                                    @endif
                                </div>
                            </div>
                            <div class="font-mono text-sm">
                                @if($race->actual_time)
                                    <span class="text-accent-secondary">{{ $race->formatted_actual_time }}</span>
                                @elseif($race->target_time)
                                    <span class="text-text-muted">{{ $race->formatted_target_time }}</span>
                                @else
                                    –
                                @endif
                            </div>
                            <div class="flex gap-2 justify-end">
                                <a href="{{ route('races.edit', $race) }}"
                                   class="btn-ghost text-sm px-2 py-1">
                                    Editar
                                </a>
                                <form method="POST" action="{{ route('races.destroy', $race) }}"
                                      class="inline"
                                      onsubmit="return confirm('¿Eliminar esta carrera?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-2 py-1 rounded-btn bg-accent-primary/10 border border-accent-primary/30
                                                   text-red-400 text-sm hover:bg-accent-primary/20 transition-colors">
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Mobile: cards -->
                <div class="md:hidden grid gap-3">
                    @foreach($pastRaces as $race)
                        <div class="p-4 rounded-card bg-bg-sidebar border border-border-subtle">
                            <div class="mb-3">
                                <div class="font-semibold mb-1">{{ $race->name }}</div>
                                <div class="text-sm text-text-muted">
                                    {{ $race->distance_label }}
                                    @if($race->status !== 'completed')
                                        · {{ $race->status_label }}
                                    @endif
                                    @if($race->location)
                                        · {{ $race->location }}
                                    @endif
                                </div>
                                <div class="font-mono text-xs text-text-muted mt-1">
                                    {{ $race->date->format('d/m/Y') }}
                                </div>
                                @if($race->actual_time || $race->target_time)
                                    <div class="font-mono text-sm mt-2">
                                        @if($race->actual_time)
                                            <span class="text-accent-secondary">{{ $race->formatted_actual_time }}</span>
                                        @elseif($race->target_time)
                                            <span class="text-text-muted">{{ $race->formatted_target_time }}</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <div class="flex gap-2">
                                <a href="{{ route('races.edit', $race) }}"
                                   class="btn-ghost flex-1 justify-center min-h-touch text-sm">
                                    Editar
                                </a>
                                <form method="POST" action="{{ route('races.destroy', $race) }}"
                                      class="flex-1"
                                      onsubmit="return confirm('¿Eliminar esta carrera?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="w-full px-3 py-2 rounded-btn bg-accent-primary/10 border border-accent-primary/30
                                                   text-red-400 text-sm hover:bg-accent-primary/20 transition-colors min-h-touch">
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4">
                    {{ $pastRaces->links() }}
                </div>
            @else
                <div class="text-center py-8 px-4 text-text-muted">
                    No hay carreras pasadas registradas.
                </div>
            @endif
        </x-card>
    </section>

    <section>
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-4">
            <h2 class="font-display text-xl">Constancia</h2>
            <a href="{{ route('goals.create') }}" class="btn-primary w-full sm:w-auto justify-center min-h-touch">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                    <path d="M12 5v14M5 12h14"/>
                </svg>
                Nuevo Objetivo
            </a>
        </div>

        <x-card>
            @if($goals->count() > 0)
                <div class="grid gap-3">
                    @foreach($goals as $goal)
                        <div class="p-4 rounded-card bg-bg-sidebar border {{ $goal->status === 'active' ? 'border-accent-secondary/30' : 'border-border-subtle' }}">
                            <div class="flex flex-col lg:flex-row lg:items-center gap-4">
                                <!-- Información del objetivo -->
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 mb-2 flex-wrap">
                                        <span class="px-2 py-1 rounded-btn bg-accent-secondary/10 border border-accent-secondary/30 text-xs uppercase tracking-wide">
                                            {{ $goal->type_label }}
                                        </span>
                                        <span class="px-2 py-1 rounded-btn bg-bg-main border border-border-subtle text-xs">
                                            {{ $goal->status_label }}
                                        </span>
                                    </div>
                                    <div class="text-base font-semibold mb-1">{{ $goal->title }}</div>
                                    <div class="text-sm text-text-muted">
                                        {{ $goal->getTargetDescription() }}
                                        @if($goal->target_date)
                                            · Fecha límite: {{ $goal->target_date->format('d/m/Y') }}
                                            @if($goal->days_until !== null && $goal->days_until >= 0)
                                                <span class="text-accent-secondary">({{ $goal->days_until }} días)</span>
                                            @elseif($goal->isOverdue())
                                                <span class="text-red-400">(vencido)</span>
                                            @endif
                                        @endif
                                    </div>
                                    @if($goal->progress_percentage > 0)
                                        <div class="mt-3">
                                            <div class="w-full h-1 bg-bg-main rounded-full overflow-hidden">
                                                <div class="h-full bg-accent-secondary transition-all duration-300" style="width: {{ $goal->progress_percentage }}%"></div>
                                            </div>
                                            <div class="text-xs text-text-muted mt-1">
                                                {{ $goal->progress_percentage }}% completado
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                <!-- Acciones -->
                                <div class="flex gap-2 lg:flex-col xl:flex-row">
                                    <a href="{{ route('goals.edit', $goal) }}"
                                       class="btn-ghost flex-1 lg:flex-initial justify-center min-h-touch text-sm">
                                        Editar
                                    </a>
                                    <form method="POST" action="{{ route('goals.destroy', $goal) }}"
                                          class="flex-1 lg:flex-initial"
                                          onsubmit="return confirm('¿Eliminar este objetivo?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="w-full px-3 py-2 rounded-btn bg-accent-primary/10 border border-accent-primary/30
                                                       text-red-400 text-sm hover:bg-accent-primary/20 transition-colors min-h-touch">
                                            Eliminar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4">
                    {{ $goals->links() }}
                </div>
            @else
                <div class="text-center py-12 px-4">
                    <div class="text-lg mb-2">No hay objetivos registrados</div>
                    <p class="text-text-muted mb-6">Empezá a definir tus metas de constancia.</p>
                    <a href="{{ route('goals.create') }}" class="btn-primary inline-flex">
                        Crear Primer Objetivo
                    </a>
                </div>
            @endif
        </x-card>
    </section>
</x-app-layout>
