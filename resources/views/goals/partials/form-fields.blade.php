@php
    $goal = $goal ?? null;
    $oldTarget = old('target_value');
    $targetValue = (is_string($oldTarget) ? json_decode($oldTarget, true) : null) ?? $goal?->target_value ?? [];

    $distanceValue = $targetValue['distance'] ?? 50;
    $distancePeriod = $targetValue['period'] ?? 'week';

    $paceValue = (int) ($targetValue['pace'] ?? 300);
    $paceMinutes = intdiv($paceValue, 60);
    $paceSeconds = $paceValue % 60;

    $frequencySessions = $targetValue['sessions'] ?? 4;
    $frequencyPeriod = $targetValue['period'] ?? 'week';
@endphp

@if ($errors->any())
    <div class="px-4 py-3 mb-6 bg-accent-primary/10 border border-accent-primary/30 rounded-btn text-sm text-red-400">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
    <x-card title="Datos del objetivo">
        <div class="grid gap-4">
            <div>
                <label for="title" class="form-label">Título *</label>
                <input id="title" type="text" name="title" value="{{ old('title', $goal?->title) }}" required
                    class="form-input" placeholder="Correr 50 km por semana">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="goal-type" class="form-label">Tipo *</label>
                    <select name="type" id="goal-type" required class="form-select">
                        @foreach($typeOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('type', $goal?->type) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="form-label">Estado *</label>
                    <select id="status" name="status" required class="form-select">
                        @foreach($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $goal?->status ?? 'active') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="description" class="form-label">Descripción</label>
                <textarea id="description" name="description" rows="5" class="form-input resize-y">{{ old('description', $goal?->description) }}</textarea>
            </div>
        </div>
    </x-card>

    <x-card title="Meta y plazo">
        <div class="grid gap-4">
            <!-- Campos dinámicos según tipo de objetivo -->
            <div id="dynamic-fields">
                <!-- Distance type -->
                <div id="fields-distance" class="goal-type-fields hidden">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="form-label">Distancia (km) *</label>
                            <input type="number" id="distance-value" min="1" step="0.1" value="{{ $distanceValue }}" class="form-input">
                        </div>
                        <div>
                            <label class="form-label">Período *</label>
                            <select id="distance-period" class="form-select">
                                <option value="week" {{ $distancePeriod == 'week' ? 'selected' : '' }}>Por semana</option>
                                <option value="month" {{ $distancePeriod == 'month' ? 'selected' : '' }}>Por mes</option>
                            </select>
                        </div>
                    </div>
                    <small class="text-xs text-text-muted block mt-1">Ej: 50 km por semana</small>
                </div>

                <!-- Pace type -->
                <div id="fields-pace" class="goal-type-fields hidden">
                    <label class="form-label">Pace objetivo (min/km) *</label>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-xs text-text-muted block mb-1">Minutos</label>
                            <input type="number" id="pace-minutes" min="3" max="15" value="{{ $paceMinutes }}" class="form-input text-center">
                        </div>
                        <div>
                            <label class="text-xs text-text-muted block mb-1">Segundos</label>
                            <input type="number" id="pace-seconds" min="0" max="59" value="{{ $paceSeconds }}" class="form-input text-center">
                        </div>
                    </div>
                    <small class="text-xs text-text-muted block mt-1">Ej: 5m 0s = pace de 5:00/km</small>
                </div>

                <!-- Frequency type -->
                <div id="fields-frequency" class="goal-type-fields hidden">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="form-label">Sesiones *</label>
                            <input type="number" id="frequency-sessions" min="1" max="30" value="{{ $frequencySessions }}" class="form-input">
                        </div>
                        <div>
                            <label class="form-label">Período *</label>
                            <select id="frequency-period" class="form-select">
                                <option value="week" {{ $frequencyPeriod == 'week' ? 'selected' : '' }}>Por semana</option>
                                <option value="month" {{ $frequencyPeriod == 'month' ? 'selected' : '' }}>Por mes</option>
                            </select>
                        </div>
                    </div>
                    <small class="text-xs text-text-muted block mt-1">Ej: 4 sesiones por semana</small>
                </div>
            </div>

            <input type="hidden" name="target_value" id="target_value_json" value="{{ json_encode((object) $targetValue) }}">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="start_date" class="form-label">Fecha inicio</label>
                    <input id="start_date" type="date" name="start_date" value="{{ old('start_date', $goal?->start_date?->format('Y-m-d')) }}" class="form-input">
                </div>

                <div>
                    <label for="target_date" class="form-label">Fecha límite</label>
                    <input id="target_date" type="date" name="target_date" value="{{ old('target_date', $goal?->target_date?->format('Y-m-d')) }}" class="form-input">
                </div>
            </div>
        </div>
    </x-card>
</div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const goalTypeSelect = document.getElementById('goal-type');
            const allFieldSets = document.querySelectorAll('.goal-type-fields');
            const targetValueInput = document.getElementById('target_value_json');

            // Función para mostrar/ocultar campos según el tipo
            function updateFields() {
                const selectedType = goalTypeSelect.value;

                // Ocultar todos los campos
                allFieldSets.forEach(fieldset => {
                    fieldset.classList.add('hidden');
                });

                // Mostrar solo el conjunto de campos del tipo seleccionado
                const activeFieldset = document.getElementById(`fields-${selectedType}`);
                if (activeFieldset) {
                    activeFieldset.classList.remove('hidden');
                }

                // Actualizar el JSON
                updateJSON();
            }

            // Función para generar el JSON según el tipo de goal
            function updateJSON() {
                const type = goalTypeSelect.value;
                let targetValue = {};

                switch(type) {
                    case 'distance':
                        targetValue = {
                            distance: parseFloat(document.getElementById('distance-value').value) || 0,
                            period: document.getElementById('distance-period').value
                        };
                        break;

                    case 'pace':
                        const paceMin = parseInt(document.getElementById('pace-minutes').value) || 0;
                        const paceSec = parseInt(document.getElementById('pace-seconds').value) || 0;
                        targetValue = { pace: paceMin * 60 + paceSec };
                        break;

                    case 'frequency':
                        targetValue = {
                            sessions: parseInt(document.getElementById('frequency-sessions').value) || 0,
                            period: document.getElementById('frequency-period').value
                        };
                        break;
                }

                targetValueInput.value = JSON.stringify(targetValue);
            }

            // Event listeners
            goalTypeSelect.addEventListener('change', updateFields);

            // Event listeners para todos los inputs dinámicos
            document.querySelectorAll('.goal-type-fields input, .goal-type-fields select').forEach(input => {
                input.addEventListener('change', updateJSON);
                input.addEventListener('input', updateJSON);
            });

            // Inicializar
            updateFields();
        });
    </script>
