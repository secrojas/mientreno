@props(['health', 'agenda'])

@php
    $alerts = $health['alerts'];
    $isEmpty = $alerts->isEmpty() && $agenda['appointments']->isEmpty() && $agenda['tasks']->isEmpty();
@endphp

<div data-health-strip class="card p-4 mb-6">
    <div class="flex justify-between items-center gap-3">
        <span class="card-title">Salud este mes</span>
        <a href="{{ route('medical.index') }}" class="text-sm text-accent-secondary">Ver salud →</a>
    </div>

    @if($isEmpty)
        <div class="text-sm text-text-muted mt-2">Sin turnos, pendientes ni vencimientos cercanos.</div>
    @else
        <div class="grid gap-2 mt-3 text-sm">
            @foreach($alerts as $alert)
                <div class="{{ $alert->isExpired() ? 'text-red-400' : 'text-amber-400' }}">
                    {{ $alert->type->label() }}: {{ $alert->isExpired() ? 'venció' : 'vence' }} el {{ $alert->expires_at->format('d/m/Y') }}
                </div>
            @endforeach

            @foreach($agenda['appointments'] as $appointment)
                <div class="flex flex-wrap justify-between gap-2">
                    <span>{{ $appointment->title() }}</span>
                    <span class="text-text-muted">
                        {{ $appointment->scheduled_at->format('d/m H:i') }} · {{ $appointment->isAwaitingFollowUp() ? 'Falta registrar cómo fue' : $appointment->status->label() }}
                    </span>
                </div>
            @endforeach

            @foreach($agenda['tasks'] as $task)
                <div class="flex flex-wrap justify-between gap-2">
                    <span>Pendiente: {{ $task->description }}</span>
                    @if($task->due_date)
                        <span class="{{ $task->isOverdue() ? 'text-red-400' : 'text-text-muted' }}">{{ $task->due_date->format('d/m') }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
