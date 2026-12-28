@props(['health'])

@php
    $alert = $health['alerts']->first();
    $nextAppointment = $health['upcomingAppointments']->first();
@endphp

<a href="{{ route('medical.index') }}"
   data-health-strip
   class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 rounded-card border text-sm transition-colors
          {{ $alert ? ($alert->isExpired() ? 'bg-red-500/10 border-red-500/30 text-red-400' : 'bg-amber-400/10 border-amber-400/30 text-amber-400') : 'bg-bg-card border-border-subtle text-text-muted hover:text-text-main' }}">
    <span>
        @if($alert)
            {{ $alert->type->label() }}: {{ $alert->isExpired() ? 'venció' : 'vence' }} el {{ $alert->expires_at->format('d/m/Y') }}
        @elseif($nextAppointment)
            Próximo turno: {{ $nextAppointment->title() }}, {{ $nextAppointment->scheduled_at->format('d/m H:i') }}
        @else
            Salud: {{ $health['totals']['documents'] }} {{ $health['totals']['documents'] === 1 ? 'estudio guardado' : 'estudios guardados' }}, sin vencimientos cercanos
        @endif
    </span>
    <span class="text-xs">Ver salud →</span>
</a>
