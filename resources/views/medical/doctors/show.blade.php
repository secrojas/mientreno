<x-app-layout :title="$doctor->name">
    <div x-data="{ editing: false, addingLocation: false }" class="max-w-7xl mx-auto">
        <header class="mb-8">
            <a href="{{ route('medical.doctors.index') }}" class="text-sm text-text-muted hover:text-text-main">← Profesionales</a>
            <div class="flex flex-wrap items-center gap-3 mt-2">
                <h1 class="font-display text-responsive-2xl">{{ $doctor->name }}</h1>
                <span class="px-2 py-0.5 rounded-full text-xs border {{ $doctor->status->badgeClass() }}">{{ $doctor->status->label() }}</span>
            </div>
            <p class="text-text-muted">{{ $doctor->specialty ?: 'Sin especialidad' }}{{ $doctor->license_number ? ' · Matrícula '.$doctor->license_number : '' }}</p>
        </header>

        @include('medical.doctors.feedback')

        <div class="flex flex-wrap gap-2 mb-4">
            @if($doctor->phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $doctor->phone) }}" class="btn-ghost text-sm">Llamar {{ $doctor->phone }}</a>@endif
            @if($doctor->whatsappUrl())<a href="{{ $doctor->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" class="btn-ghost text-sm">WhatsApp</a>@endif
            @if($doctor->email)<a href="mailto:{{ $doctor->email }}" class="btn-ghost text-sm">{{ $doctor->email }}</a>@endif
            @if($doctor->website)<a href="{{ $doctor->website }}" target="_blank" rel="noopener noreferrer" class="btn-ghost text-sm">Web</a>@endif
            <button type="button" @click="editing = !editing" class="btn-secondary text-sm">Editar datos</button>
            <form action="{{ route('medical.doctors.destroy', $doctor) }}" method="POST"
                  onsubmit="return confirm('¿Eliminar este profesional? Tus estudios, órdenes y turnos se conservan, sin profesional asignado.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-ghost text-sm text-red-400">Eliminar</button>
            </form>
        </div>

        @if($doctor->referred_by)<p class="text-sm text-text-muted mb-1">Recomendado por {{ $doctor->referred_by }}</p>@endif
        @if($doctor->notes)<p class="text-sm text-text-muted mb-4 whitespace-pre-line">{{ $doctor->notes }}</p>@endif

        <div x-show="editing" x-cloak style="display: none;" class="mb-6">
            <x-card>
                <form action="{{ route('medical.doctors.update', $doctor) }}" method="POST">
                    @csrf
                    @method('PUT')
                    @include('medical.doctors.form', ['doctor' => $doctor])
                    <div class="flex justify-end mt-4">
                        <button type="submit" class="btn-primary text-sm">Guardar cambios</button>
                    </div>
                </form>
            </x-card>
        </div>

        <section class="my-8">
            <div class="flex items-center justify-between gap-3 mb-4">
                <h2 class="text-xs font-bold uppercase tracking-widest text-accent-secondary">Dónde atiende</h2>
                <button type="button" @click="addingLocation = !addingLocation" class="btn-primary text-sm">Agregar lugar</button>
            </div>

            <div x-show="addingLocation" x-cloak style="display: none;" class="mb-4">
                <x-card>
                    <form action="{{ route('medical.doctors.locations.store', $doctor) }}" method="POST">
                        @csrf
                        @include('medical.doctors.location-form', ['location' => null])
                        <div class="flex justify-end mt-4">
                            <button type="submit" class="btn-primary text-sm">Guardar lugar</button>
                        </div>
                    </form>
                </x-card>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                @forelse($doctor->locations as $location)
                    <div class="card" x-data="{ editingLocation: false }">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <span class="font-medium">{{ $location->name }}</span>
                            <span class="px-2 py-0.5 rounded-full text-xs border {{ $location->coverage->badgeClass() }}">{{ $location->coverage->label() }}</span>
                        </div>

                        <div class="text-sm text-text-muted space-y-1">
                            <div>{{ \App\Models\DoctorLocation::MODALITIES[$location->modality] ?? '' }}{{ $location->schedule ? ' · '.$location->schedule : '' }}</div>
                            @if($location->address)
                                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($location->address) }}" target="_blank" rel="noopener noreferrer" class="block text-accent-secondary">{{ $location->address }}</a>
                            @endif
                            @if($location->phone)<div>{{ $location->phone }}</div>@endif
                            @if($location->booking_method)<div>Turnos: {{ $location->booking_method }}</div>@endif
                            @if($location->booking_url)<a href="{{ $location->booking_url }}" target="_blank" rel="noopener noreferrer" class="block text-accent-secondary">Sacar turno</a>@endif
                            @if($location->coverage_note)<div>{{ $location->coverage_note }}</div>@endif
                            @if($location->consultation_fee)<div>Particular: ${{ number_format($location->consultation_fee, 0, ',', '.') }}</div>@endif
                            @if($location->coverage_verified_at)
                                <div class="text-xs">Verificado el {{ $location->coverage_verified_at->format('d/m/Y') }}{{ $location->coverage_insurance ? ' con '.$location->coverage_insurance : '' }}</div>
                            @endif
                            @if($location->isCoverageOutdatedFor(auth()->user()))
                                <div class="text-xs text-amber-400">Cambiaste de obra social: volvé a consultar la cobertura.</div>
                            @endif
                        </div>

                        <div class="flex gap-2 mt-3">
                            <button type="button" @click="editingLocation = !editingLocation" class="btn-ghost text-sm px-3 py-2">Editar</button>
                            <form action="{{ route('medical.doctors.locations.destroy', $location) }}" method="POST" onsubmit="return confirm('¿Eliminar este lugar?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-ghost text-sm px-3 py-2 text-red-400">Eliminar</button>
                            </form>
                        </div>

                        <div x-show="editingLocation" x-cloak style="display: none;" class="mt-4 pt-4 border-t border-white/5">
                            <form action="{{ route('medical.doctors.locations.update', $location) }}" method="POST">
                                @csrf
                                @method('PUT')
                                @include('medical.doctors.location-form', ['location' => $location])
                                <div class="flex justify-end mt-4">
                                    <button type="submit" class="btn-primary text-sm">Guardar lugar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-text-muted">Todavía no cargaste dónde atiende.</p>
                @endforelse
            </div>
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <x-card title="Turnos">
                @forelse($doctor->medicalAppointments as $appointment)
                    <a href="{{ route('medical.appointments.index') }}" class="block py-2 border-t border-white/5 text-sm">
                        <span class="font-mono">{{ $appointment->scheduled_at->format('d/m/Y H:i') }}</span> · {{ $appointment->status->label() }}
                        @if($appointment->reason)<span class="block text-xs text-text-muted">{{ $appointment->reason }}</span>@endif
                    </a>
                @empty
                    <p class="text-sm text-text-muted">Sin turnos.</p>
                @endforelse
            </x-card>

            <x-card title="Estudios">
                @forelse($doctor->medicalDocuments as $document)
                    <a href="{{ route('medical.documents.preview', $document) }}" target="_blank" class="block py-2 border-t border-white/5 text-sm">
                        {{ $document->title }}
                        <span class="block text-xs text-text-muted">{{ $document->type->label() }} {{ $document->issued_at?->format('d/m/Y') }}</span>
                    </a>
                @empty
                    <p class="text-sm text-text-muted">Sin estudios.</p>
                @endforelse
            </x-card>

            <x-card title="Órdenes">
                @forelse($doctor->medicalOrders as $order)
                    <a href="{{ route('medical.orders.preview', $order) }}" target="_blank" class="block py-2 border-t border-white/5 text-sm">
                        {{ $order->title }}
                        <span class="block text-xs text-text-muted">{{ $order->issued_at?->format('d/m/Y') }}</span>
                    </a>
                @empty
                    <p class="text-sm text-text-muted">Sin órdenes.</p>
                @endforelse
            </x-card>
        </section>
    </div>
</x-app-layout>
