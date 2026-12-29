@php
    $mode = $mode ?? 'create';
    $workout = $workout ?? null;
    $isComplete = $mode === 'complete';
    $isFunctional = $isComplete
        ? $workout->isFunctional()
        : old('discipline', $workout?->discipline->value) === \App\Enums\Discipline::Functional->value;

    $duration = old('duration', $isComplete ? null : $workout?->duration);

    if (is_numeric($duration)) {
        $duration = (int) $duration > 0
            ? sprintf('%d:%02d:%02d', intdiv((int) $duration, 3600), intdiv((int) $duration % 3600, 60), (int) $duration % 60)
            : '';
    }

    $startTime = substr((string) old('start_time', $workout?->start_time), 0, 5);
@endphp

@if ($errors->any())
    <div class="px-4 py-3 bg-accent-primary/10 border border-accent-primary/30 rounded-btn text-sm text-red-400">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

@unless($isComplete)
    <!-- Disciplina -->
    <div>
        <span class="form-label">Disciplina *</span>
        <div class="flex gap-2">
            @foreach(\App\Enums\Discipline::cases() as $discipline)
                <label class="flex-1 cursor-pointer min-h-touch">
                    <input type="radio" name="discipline" value="{{ $discipline->value }}" class="hidden"
                           @checked($discipline === \App\Enums\Discipline::Functional ? $isFunctional : ! $isFunctional)>
                    <div class="discipline-option px-3 py-2.5 rounded-btn border border-border-subtle bg-bg-sidebar text-center text-sm transition-all hover:bg-border-subtle">
                        {{ $discipline->label() }}
                    </div>
                </label>
            @endforeach
        </div>
    </div>
@endunless

<!-- Fecha, hora, tipo y estado -->
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    @unless($isComplete)
        <div>
            <label for="date" class="form-label">Fecha *</label>
            <input id="date" name="date" type="date" required
                   value="{{ old('date', $workout?->date->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
                   class="form-input">
        </div>
    @endunless

    <div>
        <label for="start_time" class="form-label">Hora de inicio</label>
        <input id="start_time" name="start_time" type="time" value="{{ $startTime }}" class="form-input">
    </div>

    @unless($isComplete)
        <div data-running-only>
            <label for="type" class="form-label">Tipo de Entrenamiento *</label>
            <select id="type" name="type" required class="form-select">
                <option value="">Seleccionar...</option>
                @foreach($types as $key => $label)
                    @continue($key === \App\Enums\Discipline::Functional->value)
                    <option value="{{ $key }}" @selected(old('type', $workout?->type) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    @endunless

    @if($mode === 'create')
        <div>
            <label for="status" class="form-label">Estado *</label>
            <select id="status" name="status" required class="form-select">
                <option value="completed" @selected(old('status', 'completed') === 'completed')>Completado</option>
                <option value="planned" @selected(old('status') === 'planned')>Planificado</option>
            </select>
            <small class="text-xs text-text-muted block mt-1">Planificado = para cargar después</small>
        </div>
    @endif
</div>

<!-- Distancia y duración -->
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    @unless($isComplete && $isFunctional)
        <div data-running-only>
            <label for="distance" class="form-label">{{ $isComplete ? 'Distancia Real (km)' : 'Distancia (km)' }} *</label>
            <input id="distance" name="distance" type="number" step="0.01" min="0" max="999" required
                   value="{{ old('distance', $workout?->distance) }}" placeholder="10.5" class="form-input">
            @if($isComplete)
                <small class="text-xs text-text-muted block mt-1" data-planned-distance="{{ $workout->distance }}"></small>
            @endif
        </div>
    @endunless

    <div>
        <label for="duration" class="form-label">Duración{{ $mode === 'create' ? '' : ' *' }}</label>
        <input id="duration" name="duration" type="text" inputmode="numeric" value="{{ $duration }}"
               pattern="(\d{1,2}:)?[0-5]?\d:[0-5]\d" title="Formato h:mm:ss" placeholder="1:03:24"
               class="form-input" @required($mode !== 'create')>
        <small class="text-xs text-text-muted block mt-1">Escribí solo los números: 10324 = 1:03:24</small>
    </div>
</div>

<!-- Métricas del reloj -->
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label for="avg_heart_rate" class="form-label">FC Promedio (bpm)</label>
        <input id="avg_heart_rate" name="avg_heart_rate" type="number" min="40" max="250"
               value="{{ old('avg_heart_rate', $workout?->avg_heart_rate) }}" placeholder="Opcional" class="form-input">
    </div>

    <div>
        <label for="calories" class="form-label">Calorías (kcal)</label>
        <input id="calories" name="calories" type="number" min="0" max="10000"
               value="{{ old('calories', $workout?->calories) }}" placeholder="Opcional" class="form-input">
    </div>

    @unless($isComplete && $isFunctional)
        <div data-running-only>
            <label for="cadence" class="form-label">Cadencia (pasos/min)</label>
            <input id="cadence" name="cadence" type="number" min="0" max="300"
                   value="{{ old('cadence', $workout?->cadence) }}" placeholder="Opcional" class="form-input">
        </div>

        <div data-running-only>
            <label for="elevation_gain" class="form-label">Desnivel + (m)</label>
            <input id="elevation_gain" name="elevation_gain" type="number" min="0"
                   value="{{ old('elevation_gain', $workout?->elevation_gain) }}" placeholder="Opcional" class="form-input">
        </div>
    @endunless
</div>

<!-- Esfuerzo -->
<div>
    <span class="form-label mb-2">Esfuerzo percibido</span>
    <div class="flex gap-2">
        @for($i = 1; $i <= 5; $i++)
            <label class="flex-1 cursor-pointer min-h-touch">
                <input type="radio" name="difficulty" value="{{ $i }}" class="hidden"
                       @checked(old('difficulty', $isComplete ? 3 : ($workout?->difficulty ?? 3)) == $i)>
                <div class="difficulty-option px-3 py-2.5 rounded-btn border border-border-subtle bg-bg-sidebar text-center text-sm transition-all hover:bg-border-subtle">
                    {{ $i }}
                </div>
            </label>
        @endfor
    </div>
    <div class="text-xs text-text-muted mt-2 flex justify-between">
        <span>1 = Muy fácil</span>
        <span>5 = Muy difícil</span>
    </div>
</div>

<!-- Notas -->
<div>
    <label for="notes" class="form-label">Notas</label>
    <textarea id="notes" name="notes" rows="4" placeholder="Sensaciones, clima, recorrido..."
              class="form-input resize-y">{{ old('notes', $isComplete ? '' : $workout?->notes) }}</textarea>
</div>

@unless($isComplete && $isFunctional)
    <div data-running-only>
        @include('workouts.partials.shoe-select', ['selectedShoeId' => $selectedShoeId ?? null])
    </div>
@endunless

@if(! $isComplete && $upcomingRaces->count() > 0)
    <div data-running-only>
        <label for="race_id" class="form-label">¿Es para una carrera específica?</label>
        <select id="race_id" name="race_id" class="form-select">
            <option value="">Ninguna (entrenamiento general)</option>
            @foreach($upcomingRaces as $race)
                <option value="{{ $race->id }}" @selected(old('race_id', $workout?->race_id) == $race->id)>
                    {{ $race->name }} - {{ $race->distance }}km ({{ $race->date->format('d/m/Y') }})
                </option>
            @endforeach
        </select>
        <small class="text-xs text-text-muted block mt-1">Vinculá este entreno a una carrera próxima para mejor seguimiento.</small>
    </div>
@endif

<script>
    (() => {
        const form = document.currentScript.closest('form');
        const selected = ['!border-accent-primary', '!bg-accent-primary/10'];

        function paint(name, optionClass) {
            form.querySelectorAll(`input[name="${name}"]`).forEach((input) => {
                const option = input.parentElement.querySelector(optionClass);
                selected.forEach((className) => option.classList.toggle(className, input.checked));
            });
        }

        function applyDiscipline() {
            const isFunctional = form.querySelector('input[name="discipline"]:checked')?.value === 'functional';

            form.querySelectorAll('[data-running-only]').forEach((block) => {
                block.classList.toggle('hidden', isFunctional);
                block.querySelectorAll('input, select').forEach((field) => field.disabled = isFunctional);
            });
        }

        form.addEventListener('change', (event) => {
            if (event.target.name === 'difficulty') {
                paint('difficulty', '.difficulty-option');
            }

            if (event.target.name === 'discipline') {
                paint('discipline', '.discipline-option');
                applyDiscipline();
            }
        });

        form.querySelector('#duration').addEventListener('input', (event) => {
            const digits = event.target.value.replace(/\D/g, '').slice(-6);
            event.target.value = digits.replace(/\B(?=(\d{2})+$)/g, ':');
        });

        const hint = form.querySelector('[data-planned-distance]');

        function showDistanceDifference() {
            const actual = parseFloat(form.querySelector('#distance').value) || 0;
            const difference = actual - parseFloat(hint.dataset.plannedDistance);

            hint.textContent = actual === 0 || difference === 0
                ? ''
                : `${difference > 0 ? '+' : ''}${difference.toFixed(2)} km respecto de lo planificado`;
        }

        if (hint) {
            form.querySelector('#distance').addEventListener('input', showDistanceDifference);
        }

        document.addEventListener('DOMContentLoaded', () => {
            paint('difficulty', '.difficulty-option');

            if (form.querySelector('input[name="discipline"]')) {
                paint('discipline', '.discipline-option');
                applyDiscipline();
            }
        });
    })();
</script>
