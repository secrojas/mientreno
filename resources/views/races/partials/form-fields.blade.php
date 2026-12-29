@php
    $race = $race ?? null;

    $formatDuration = fn ($value) => is_numeric($value) && (int) $value > 0
        ? sprintf('%d:%02d:%02d', intdiv((int) $value, 3600), intdiv((int) $value % 3600, 60), (int) $value % 60)
        : $value;
@endphp

@if ($errors->any())
    <div class="px-4 py-3 mb-6 bg-accent-primary/10 border border-accent-primary/30 rounded-btn text-sm text-red-400">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
    <x-card title="Datos de la carrera">
        <div class="grid gap-4">
            <div>
                <label for="name" class="form-label">Nombre de la carrera *</label>
                <input id="name" type="text" name="name" value="{{ old('name', $race?->name) }}" required
                    class="form-input" placeholder="Maratón de Buenos Aires">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="distance" class="form-label">Distancia (km) *</label>
                    <input id="distance" type="number" name="distance" value="{{ old('distance', $race?->distance) }}" required
                        step="0.01" min="0.1" max="999" list="common-distances" class="form-input" placeholder="10">
                    <datalist id="common-distances">
                        @foreach($commonDistances as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </datalist>
                </div>

                <div>
                    <label for="date" class="form-label">Fecha *</label>
                    <input id="date" type="date" name="date" value="{{ old('date', $race?->date->format('Y-m-d')) }}" required class="form-input">
                </div>
            </div>

            <div>
                <label for="location" class="form-label">Ubicación</label>
                <input id="location" type="text" name="location" value="{{ old('location', $race?->location) }}"
                    class="form-input" placeholder="Buenos Aires, Argentina">
            </div>

            <div>
                <label for="status" class="form-label">Estado *</label>
                <select id="status" name="status" required class="form-select">
                    @foreach($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $race?->status ?? 'upcoming') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </x-card>

    <x-card title="Objetivo y resultado">
        <div class="grid gap-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach(['target_time' => 'Tiempo objetivo', 'actual_time' => 'Tiempo real'] as $field => $label)
                    <div>
                        <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" type="text" inputmode="numeric" data-duration
                            value="{{ $formatDuration(old($field, $race?->{$field})) }}"
                            pattern="(\d{1,2}:)?[0-5]?\d:[0-5]\d" title="Formato h:mm:ss" placeholder="0:50:00" class="form-input">
                    </div>
                @endforeach
            </div>
            <small class="text-xs text-text-muted block">Escribí solo los números: 10324 = 1:03:24</small>

            <div>
                <label for="position" class="form-label">Posición general</label>
                <input id="position" type="number" name="position" value="{{ old('position', $race?->position) }}" min="1" class="form-input">
            </div>

            <div>
                <label for="notes" class="form-label">Notas</label>
                <textarea id="notes" name="notes" rows="6" class="form-input resize-y" placeholder="Notas adicionales...">{{ old('notes', $race?->notes) }}</textarea>
            </div>
        </div>
    </x-card>
</div>

<script>
    document.currentScript.closest('form').querySelectorAll('[data-duration]').forEach((input) => {
        input.addEventListener('input', () => {
            const digits = input.value.replace(/\D/g, '').slice(-6);
            input.value = digits.replace(/\B(?=(\d{2})+$)/g, ':');
        });
    });
</script>
