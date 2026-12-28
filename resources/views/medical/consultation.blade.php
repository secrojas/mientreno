<x-app-layout title="Preparar consulta">
    <div class="max-w-3xl mx-auto">
        <header class="mb-6">
            <a href="{{ route('medical.appointments.index') }}" class="text-sm text-text-muted hover:text-text-main">← Turnos</a>
            <h1 class="font-display text-responsive-2xl mt-2">Preparar consulta</h1>
            <p class="text-text-muted">{{ $appointment->title() }} · {{ $appointment->scheduled_at->format('d/m/Y H:i') }}</p>
        </header>

        @if(session('share_url'))
            <div class="px-5 py-4 mb-6 border rounded-card bg-accent-secondary/10 border-accent-secondary/30 text-sm">
                <p class="text-accent-secondary mb-2">Link listo, válido hasta el {{ session('share_expires_at') }}. No pide iniciar sesión.</p>
                <input type="text" readonly value="{{ session('share_url') }}" onclick="this.select()" aria-label="Link para compartir" class="form-input mb-2">
                <a href="{{ session('share_url') }}" target="_blank" rel="noopener" class="text-accent-secondary">Ver lo que va a ver el profesional →</a>
            </div>
        @elseif(session('status') === 'consultation-saved')
            <div class="px-5 py-4 mb-6 border rounded-card bg-accent-secondary/10 border-accent-secondary/30 text-accent-secondary text-sm">Consulta guardada.</div>
        @endif

        @if($errors->any())
            <div class="mb-6 px-4 py-3 bg-red-500/10 border border-red-500/30 rounded-card text-red-400 text-sm">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('medical.appointments.prepare.update', $appointment) }}" method="POST" class="card grid gap-5">
            @csrf
            @method('PUT')

            <div>
                <label for="questions" class="form-label">Preguntas para la consulta</label>
                <textarea id="questions" name="questions" rows="5" maxlength="2000" class="form-input">{{ old('questions', $appointment->questions) }}</textarea>
            </div>

            <fieldset>
                <legend class="form-label">Estudios a incluir</legend>
                <div class="grid gap-2 max-h-72 overflow-y-auto">
                    @forelse($documents as $document)
                        <label class="flex items-center gap-3 p-3 rounded-btn bg-bg-sidebar border border-border-subtle text-sm cursor-pointer">
                            <input type="checkbox" name="document_ids[]" value="{{ $document->id }}" @checked(in_array($document->id, $selectedIds))
                                   class="w-4 h-4 rounded border-border-subtle text-accent-secondary">
                            <span class="flex-1">{{ $document->title }}</span>
                            <span class="text-xs text-text-muted">{{ $document->issued_at?->format('d/m/Y') }}</span>
                        </label>
                    @empty
                        <p class="text-sm text-text-muted">Todavía no subiste estudios.</p>
                    @endforelse
                </div>
            </fieldset>

            <div>
                <label for="training_period_months" class="form-label">Resumen de entrenamiento</label>
                <select id="training_period_months" name="training_period_months" class="form-select">
                    <option value="">No incluir</option>
                    @foreach(\App\Enums\TrainingReportPeriod::cases() as $period)
                        <option value="{{ $period->value }}" @selected($report?->training_period_months === $period)>{{ $period->label() }}</option>
                    @endforeach
                </select>
            </div>

            <p class="text-xs text-text-muted">El link muestra las preguntas, los estudios elegidos, tu obra social y el entrenamiento si lo incluís. Los cambios que guardes se ven en un link ya enviado.</p>

            <div class="flex flex-col sm:flex-row justify-end gap-3">
                <button type="submit" class="btn-ghost justify-center">Guardar</button>
                <button type="submit" name="share" value="1" class="btn-primary justify-center">Guardar y generar link</button>
            </div>
        </form>
    </div>
</x-app-layout>
