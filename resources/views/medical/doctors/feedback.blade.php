@php
    $messages = [
        'doctor-created' => 'Profesional agregado. Sumale dónde atiende.',
        'doctor-updated' => 'Profesional actualizado.',
        'doctor-deleted' => 'Profesional eliminado.',
        'location-created' => 'Lugar de atención agregado.',
        'location-updated' => 'Lugar de atención actualizado.',
        'location-deleted' => 'Lugar de atención eliminado.',
    ];
@endphp

@if(isset($messages[session('status')]))
    <div class="px-5 py-4 mb-6 border rounded-card text-sm bg-accent-secondary/10 border-accent-secondary/30 text-accent-secondary">
        {{ $messages[session('status')] }}
    </div>
@endif

@if($errors->any())
    <div class="mb-6 px-4 py-3 bg-red-500/10 border border-red-500/30 rounded-card text-red-400 text-sm">
        <ul class="list-disc list-inside space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
