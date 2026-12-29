<x-app-layout>
    <!-- Header -->
    <header class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
        <div class="flex flex-col gap-1">
            <h1 class="font-display text-responsive-2xl">Dashboard</h1>
            <p class="text-responsive-sm text-text-muted">Resumen de tus entrenamientos y actividad reciente.</p>
        </div>
        <div class="w-full sm:w-auto">
            <a href="{{ route('workouts.create') }}" class="btn-primary w-full sm:w-auto justify-center">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4">
                    <path d="M12 5v14M5 12h14"/>
                </svg>
                Nuevo entreno
            </a>
        </div>
    </header>

    @if($health['totals']['documents'] > 0 || $agenda['appointments']->isNotEmpty() || $agenda['tasks']->isNotEmpty())
        <x-health-strip :health="$health" :agenda="$agenda" />
    @endif

    <!-- Shoes alert -->
    @if($shoesNeedingAttention->isNotEmpty())
        @php
            $wornShoe = $shoesNeedingAttention->first(fn ($shoe) => $shoe->condition() === \App\Enums\ShoeCondition::Worn);
            $alertShoe = $wornShoe ?? $shoesNeedingAttention->first();
        @endphp
        <a href="{{ route('shoes.index') }}"
           class="mb-6 px-5 py-4 rounded-card border flex items-center gap-3 transition-colors {{ $wornShoe ? 'bg-accent-primary/10 border-accent-primary/30 hover:border-accent-primary/60' : 'bg-amber-400/10 border-amber-400/30 hover:border-amber-400/60' }}">
            <svg class="w-5 h-5 shrink-0 {{ $wornShoe ? 'text-accent-primary' : 'text-amber-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M2 17h17a3 3 0 0 0 3-3v-1l-6-2-3-5H8L6 9 2 10z"/><path d="M2 20h20"/>
            </svg>
            <span class="text-sm flex-1">
                @if($wornShoe)
                    <strong>Tus {{ $alertShoe->name() }} superaron su vida útil</strong>
                    <span class="text-text-muted">({{ number_format($alertShoe->totalKm(), 0, ',', '.') }} km).</span>
                @else
                    <strong>Tus {{ $alertShoe->name() }} se acercan al límite</strong>
                    <span class="text-text-muted">— les quedan {{ number_format($alertShoe->remainingKm(), 0, ',', '.') }} km.</span>
                @endif
                @if($shoesNeedingAttention->count() > 1)
                    <span class="text-text-muted">Y {{ $shoesNeedingAttention->count() - 1 }} {{ $shoesNeedingAttention->count() - 1 === 1 ? 'par más' : 'pares más' }} para revisar.</span>
                @endif
            </span>
            <span class="text-xs text-text-muted hidden sm:inline">Ver zapatillas →</span>
        </a>
    @endif

    <!-- Semana y mes -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <x-period-summary title="Esta semana" comparedTo="que la semana pasada a esta altura" :current="$week" :previous="$previousWeek" />
        <x-period-summary :title="ucfirst(now()->locale('es')->monthName)" comparedTo="que el mes pasado a esta altura" :current="$month" :previous="$previousMonth" />
    </section>

    <!-- Main Content -->
    <section class="grid grid-cols-1 lg:grid-cols-[2fr_1.2fr] gap-6">
        <x-card title="Entrenamientos recientes" subtitle="Tus últimas 5 sesiones completadas.">
            <x-slot:headerAction>
                <a href="{{ route('workouts.index') }}" class="text-sm text-accent-secondary hover:text-accent-secondary/80 transition-colors">Ver todos</a>
            </x-slot:headerAction>

            <div class="grid gap-2">
                @forelse($recentWorkouts as $workout)
                    <a href="{{ route('workouts.edit', $workout) }}"
                       class="block p-3 rounded-btn bg-bg-sidebar border border-border-subtle hover:border-accent-primary/30 transition-all duration-150">
                        <div class="flex justify-between gap-3">
                            <span class="text-sm font-medium truncate">{{ $workout->type_label }}</span>
                            <span class="font-mono text-sm text-text-muted">
                                {{ $workout->date->format('d/m') }}{{ $workout->start_time ? ' · '.substr($workout->start_time, 0, 5) : '' }}
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-3 mt-1 font-mono text-xs text-text-muted">
                            @unless($workout->isFunctional())
                                <span class="text-text-main">{{ $workout->distance }} km</span>
                                <span class="text-accent-secondary">{{ $workout->formatted_pace }}</span>
                            @endunless
                            @if($workout->duration)
                                <span>{{ $workout->formatted_duration }}</span>
                            @endif
                            @if($workout->avg_heart_rate)
                                <span>{{ $workout->avg_heart_rate }} ppm</span>
                            @endif
                            @if($workout->calories)
                                <span>{{ $workout->calories }} kcal</span>
                            @endif
                            @if($workout->cadence)
                                <span>{{ $workout->cadence }} pasos/min</span>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="text-center py-8 px-4 text-text-muted text-sm">
                        No hay entrenamientos completados todavía.
                        <a href="{{ route('workouts.create') }}" class="text-accent-secondary block mt-2">Cargar el primero</a>
                    </div>
                @endforelse
            </div>
        </x-card>

        <!-- Right Panel -->
        <div class="flex flex-col gap-6">
            <x-card title="Próxima carrera">
                <x-slot:headerAction>
                    <a href="{{ businessRoute('metas.index') }}" class="text-sm text-accent-secondary hover:text-accent-secondary/80 transition-colors">Ver metas</a>
                </x-slot:headerAction>

                @if($nextRace)
                    <div class="p-3 rounded-btn bg-bg-sidebar border border-border-subtle">
                        <div class="text-sm font-medium">{{ $nextRace->name }}</div>
                        <div class="text-xs text-text-muted mt-1">
                            {{ $nextRace->date->format('d/m/Y') }} · {{ $nextRace->distance_label }} · {{ $nextRace->days_until === 0 ? 'hoy' : 'en '.$nextRace->days_until.' días' }}
                        </div>
                        @if($nextRace->target_time)
                            <div class="text-xs text-text-muted mt-1">
                                Objetivo: <span class="font-mono">{{ $nextRace->formatted_target_time }}</span>
                            </div>
                        @endif
                    </div>
                @else
                    <a href="{{ route('races.create') }}" class="text-sm text-accent-secondary">Agregar una carrera</a>
                @endif
            </x-card>

            <!-- Constancia -->
            <x-card title="Constancia" :subtitle="$activeGoals->count() . ' objetivo(s)'">
                <x-slot:headerAction>
                    <a href="{{ businessRoute('metas.index') }}" class="text-sm text-accent-secondary hover:text-accent-secondary/80 transition-colors">Ver todos</a>
                </x-slot:headerAction>

                @if($activeGoals->count() > 0)
                    <div class="grid gap-3">
                        @foreach($activeGoals as $goal)
                            <div class="p-3 rounded-btn bg-bg-sidebar border border-accent-secondary/30">
                                <div class="flex justify-between items-start mb-2">
                                    <span class="px-2 py-1 rounded text-[10px] uppercase tracking-wider
                                                 bg-accent-secondary/10 border border-accent-secondary/30 text-accent-secondary">
                                        {{ $goal->type_label }}
                                    </span>
                                    @if($goal->target_date && $goal->days_until !== null)
                                        <span class="text-xs text-text-muted">
                                            {{ $goal->days_until >= 0 ? $goal->days_until . ' días' : 'Vencido' }}
                                        </span>
                                    @endif
                                </div>
                                <div class="text-sm font-medium mb-1">{{ $goal->title }}</div>
                                <div class="text-xs text-text-muted">{{ $goal->getTargetDescription() }}</div>
                                @if($goal->progress_percentage > 0)
                                    <div class="mt-2">
                                        <div class="w-full h-1 bg-border-subtle rounded-full overflow-hidden">
                                            <div class="h-full bg-accent-secondary transition-all duration-300"
                                                 style="width: {{ $goal->progress_percentage }}%"></div>
                                        </div>
                                        <div class="text-xs text-text-muted mt-1">{{ $goal->progress_percentage }}%</div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-6 text-text-muted text-sm">
                        No hay objetivos activos.
                        <br>
                        <a href="{{ route('goals.create') }}" class="text-accent-secondary hover:text-accent-secondary/80 mt-2 inline-block">Crear objetivo</a>
                    </div>
                @endif
            </x-card>

            <!-- Weekly Completion -->
            <x-card title="Cumplimiento Semanal" :subtitle="'Semana ' . now()->isoWeek">
                <x-slot:headerAction>
                    <a href="{{ route('workouts.index', ['status' => 'planned']) }}" class="text-sm text-accent-secondary hover:text-accent-secondary/80 transition-colors">Ver planificados</a>
                </x-slot:headerAction>

                @if($weeklyCompletion['total'] > 0)
                    <div class="p-3 rounded-btn bg-bg-sidebar border border-border-subtle">
                        <!-- Big percentage -->
                        <div class="text-center mb-4">
                            <div class="text-5xl font-bold font-mono text-accent-secondary">
                                {{ $weeklyCompletion['percentage'] }}%
                            </div>
                            <div class="text-xs text-text-muted mt-1">
                                {{ $weeklyCompletion['completed'] }} de {{ $weeklyCompletion['total'] }} entrenamientos completados
                            </div>
                        </div>

                        <!-- Progress bar -->
                        <div class="w-full h-1.5 bg-border-subtle rounded-full overflow-hidden mb-4">
                            <div class="h-full bg-accent-secondary transition-all duration-300"
                                 style="width: {{ $weeklyCompletion['percentage'] }}%"></div>
                        </div>

                        <!-- Breakdown -->
                        <div class="grid grid-cols-3 gap-2 text-xs">
                            <div class="text-center p-2 rounded bg-accent-secondary/5 border border-accent-secondary/20">
                                <div class="font-semibold text-lg text-accent-secondary">{{ $weeklyCompletion['completed'] }}</div>
                                <div class="text-text-muted mt-0.5">Completados</div>
                            </div>
                            <div class="text-center p-2 rounded bg-blue-500/5 border border-blue-500/20">
                                <div class="font-semibold text-lg text-blue-400">{{ $weeklyCompletion['planned'] }}</div>
                                <div class="text-text-muted mt-0.5">Planificados</div>
                            </div>
                            <div class="text-center p-2 rounded bg-yellow-500/5 border border-yellow-500/20">
                                <div class="font-semibold text-lg text-yellow-400">{{ $weeklyCompletion['skipped'] }}</div>
                                <div class="text-text-muted mt-0.5">Saltados</div>
                            </div>
                        </div>

                        @if($weeklyCompletion['planned'] > 0)
                            <div class="mt-3 p-2 rounded bg-blue-500/5 border border-blue-500/20 text-center">
                                <div class="text-xs text-blue-400">
                                    ¡Tenés {{ $weeklyCompletion['planned'] }} {{ $weeklyCompletion['planned'] === 1 ? 'entrenamiento planificado' : 'entrenamientos planificados' }} pendientes!
                                </div>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="text-center py-6 text-text-muted text-sm">
                        No hay entrenamientos esta semana.
                        <br>
                        <a href="{{ route('workouts.create') }}" class="text-accent-secondary hover:text-accent-secondary/80 mt-2 inline-block">Planificar entrenamientos</a>
                    </div>
                @endif
            </x-card>

        </div>
    </section>
</x-app-layout>
