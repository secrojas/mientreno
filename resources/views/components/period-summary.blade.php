@props(['title', 'comparedTo', 'current', 'previous'])

@php
    $time = fn (int $seconds) => intdiv($seconds, 3600) > 0
        ? intdiv($seconds, 3600).'h '.intdiv($seconds % 3600, 60).'m'
        : intdiv($seconds % 3600, 60).'m';
    $difference = $current['sessions'] - $previous['sessions'];
    $kmDifference = $current['distance'] - $previous['distance'];

    $stats = [
        'Kilómetros' => number_format($current['distance'], 1, ',', '.'),
        'Sesiones' => $current['sessions'],
        'Tiempo' => $time($current['duration']),
        'Ritmo' => $current['pace'] ? sprintf('%d:%02d', intdiv($current['pace'], 60), $current['pace'] % 60) : '–',
    ];
@endphp

<x-card :title="$title">
    <div class="grid grid-cols-2 gap-2">
        @foreach($stats as $label => $value)
            <div class="p-3 rounded-btn bg-bg-sidebar border border-border-subtle">
                <div class="text-xs text-text-muted">{{ $label }}</div>
                <div class="text-xl font-semibold font-mono">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="text-xs text-text-muted mt-3">
        Running {{ $current['running'] }} · Funcional {{ $current['functional'] }}{{ $current['calories'] > 0 ? ' · '.number_format($current['calories'], 0, ',', '.').' kcal' : '' }}
    </div>

    @if($previous['sessions'] > 0)
        <div class="text-xs mt-1 text-accent-secondary">
            {{ $kmDifference >= 0 ? '+' : '' }}{{ number_format($kmDifference, 1, ',', '.') }} km y {{ $difference >= 0 ? '+' : '' }}{{ $difference }} sesiones {{ $comparedTo }}
        </div>
    @endif
</x-card>
