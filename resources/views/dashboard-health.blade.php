<x-app-layout title="Inicio">
    <header class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
        <div class="flex flex-col gap-1">
            <h1 class="font-display text-responsive-2xl">Tu salud</h1>
            <p class="text-responsive-sm text-text-muted">Vencimientos, estudios y órdenes en un solo lugar.</p>
        </div>
        <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
            <a href="{{ route('medical.orders.index') }}" class="btn-ghost justify-center">Subir orden</a>
            <a href="{{ route('medical.index') }}" class="btn-primary justify-center">Subir estudio</a>
        </div>
    </header>

    @if($health['alerts']->isNotEmpty())
        <section class="grid gap-3 mb-6">
            @foreach($health['alerts'] as $alert)
                <a href="{{ route('medical.index') }}"
                   class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 rounded-card border text-sm
                          {{ $alert->isExpired() ? 'bg-red-500/10 border-red-500/30 text-red-400' : 'bg-amber-400/10 border-amber-400/30 text-amber-400' }}">
                    <span><strong>{{ $alert->title }}</strong> · {{ $alert->type->label() }}</span>
                    <span>{{ $alert->isExpired() ? 'Venció' : 'Vence' }} el {{ $alert->expires_at->format('d/m/Y') }}</span>
                </a>
            @endforeach
        </section>
    @endif

    <x-card title="Próximos turnos" class="mb-6">
        <x-slot:headerAction>
            <a href="{{ route('medical.appointments.index') }}" class="text-sm text-accent-secondary hover:text-accent-secondary/80 transition-colors">Ver turnos</a>
        </x-slot:headerAction>

        @if($health['awaitingFollowUp'] > 0)
            <a href="{{ route('medical.appointments.index') }}" class="block mb-3 text-sm text-amber-400">
                Tenés {{ $health['awaitingFollowUp'] }} {{ $health['awaitingFollowUp'] === 1 ? 'turno pasado sin registrar' : 'turnos pasados sin registrar' }}.
            </a>
        @endif

        <div class="grid gap-2">
            @forelse($health['upcomingAppointments'] as $appointment)
                <a href="{{ route('medical.appointments.index') }}"
                   class="flex flex-wrap items-center justify-between gap-2 p-3 rounded-btn bg-bg-sidebar border border-border-subtle hover:border-accent-primary/30 transition-colors">
                    <div class="min-w-0">
                        <div class="text-sm font-medium truncate">{{ $appointment->title() }}</div>
                        <div class="text-xs text-text-muted truncate">{{ $appointment->location }}</div>
                    </div>
                    <span class="font-mono text-sm text-accent-secondary">{{ $appointment->scheduled_at->format('d/m H:i') }}</span>
                </a>
            @empty
                <p class="text-center py-4 text-sm text-text-muted">No tenés turnos programados.</p>
            @endforelse
        </div>
    </x-card>

    <section class="grid-responsive-4 gap-4 mb-6">
        <x-metric-card
            label="Apto médico"
            :value="$health['fitnessCertificate'] ? ($health['fitnessCertificate']->isExpired() ? 'Vencido' : 'Vigente') : '—'"
            :subtitle="$health['fitnessCertificate']?->expires_at ? 'Vence ' . $health['fitnessCertificate']->expires_at->format('d/m/Y') : ($health['fitnessCertificate'] ? 'Sin fecha de vencimiento' : 'Sin cargar')"
            accent="primary"
        />
        <x-metric-card label="Estudios" :value="$health['totals']['documents']" subtitle="Guardados" />
        <x-metric-card label="Órdenes" :value="$health['totals']['orders']" subtitle="Guardadas" />
        <x-metric-card label="Profesionales" :value="$health['totals']['doctors']" subtitle="En tu agenda" />
    </section>

    <section class="grid grid-cols-1 lg:grid-cols-[2fr_1.2fr] gap-6">
        <x-card title="Últimos estudios" subtitle="Los 5 más recientes.">
            <x-slot:headerAction>
                <a href="{{ route('medical.index') }}" class="text-sm text-accent-secondary hover:text-accent-secondary/80 transition-colors">Ver todos</a>
            </x-slot:headerAction>

            <div class="grid gap-2">
                @forelse($health['recentDocuments'] as $document)
                    <a href="{{ route('medical.documents.preview', $document) }}" target="_blank"
                       class="flex flex-wrap items-center justify-between gap-2 p-3 rounded-btn bg-bg-sidebar border border-border-subtle hover:border-accent-primary/30 transition-colors">
                        <div class="min-w-0">
                            <div class="text-sm font-medium truncate">{{ $document->title }}</div>
                            <div class="text-xs text-text-muted">
                                {{ $document->issued_at?->format('d/m/Y') }}{{ $document->doctor ? ' · ' . $document->doctor->name : '' }}
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-xs border {{ $document->type->badgeClass() }}">{{ $document->type->label() }}</span>
                    </a>
                @empty
                    <p class="text-center py-8 text-sm text-text-muted">Todavía no subiste estudios.</p>
                @endforelse
            </div>
        </x-card>

        <div class="flex flex-col gap-6">
            <x-card title="Últimas órdenes">
                <x-slot:headerAction>
                    <a href="{{ route('medical.orders.index') }}" class="text-sm text-accent-secondary hover:text-accent-secondary/80 transition-colors">Ver todas</a>
                </x-slot:headerAction>

                <div class="grid gap-2">
                    @forelse($health['recentOrders'] as $order)
                        <a href="{{ route('medical.orders.preview', $order) }}" target="_blank"
                           class="p-3 rounded-btn bg-bg-sidebar border border-border-subtle hover:border-accent-primary/30 transition-colors">
                            <div class="text-sm font-medium truncate">{{ $order->title }}</div>
                            <div class="text-xs text-text-muted">
                                {{ $order->issued_at?->format('d/m/Y') }}{{ $order->doctor ? ' · ' . $order->doctor->name : '' }}
                            </div>
                        </a>
                    @empty
                        <p class="text-center py-6 text-sm text-text-muted">Sin órdenes cargadas.</p>
                    @endforelse
                </div>
            </x-card>

            <x-card title="Tu credencial">
                @if(auth()->user()->health_insurance_provider)
                    <div class="p-3 rounded-btn bg-bg-sidebar border border-border-subtle">
                        <div class="text-lg font-semibold">
                            {{ auth()->user()->health_insurance_provider }} {{ auth()->user()->health_insurance_plan }}
                        </div>
                        <div class="font-mono text-sm text-text-muted">{{ auth()->user()->health_insurance_member_number }}</div>
                    </div>
                @else
                    <p class="text-sm text-text-muted">
                        <a href="{{ route('profile.edit') }}" class="text-accent-secondary">Cargá tu obra social</a> para tenerla a mano.
                    </p>
                @endif
            </x-card>
        </div>
    </section>
</x-app-layout>
