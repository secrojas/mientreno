<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label class="form-label">Lugar <span class="text-accent-primary">*</span></label>
        <input type="text" name="name" value="{{ $location?->name }}" placeholder="ej: Sanatorio, consultorio propio" required class="form-input">
    </div>
    <div>
        <label class="form-label">Modalidad</label>
        <select name="modality" class="form-select">
            @foreach(\App\Models\DoctorLocation::MODALITIES as $value => $label)
                <option value="{{ $value }}" @selected($location?->modality === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="sm:col-span-2">
        <label class="form-label">Dirección</label>
        <input type="text" name="address" value="{{ $location?->address }}" class="form-input">
    </div>
    <div>
        <label class="form-label">Días y horarios</label>
        <input type="text" name="schedule" value="{{ $location?->schedule }}" placeholder="ej: lunes y miércoles 14 a 18" class="form-input">
    </div>
    <div>
        <label class="form-label">Teléfono del lugar</label>
        <input type="text" name="phone" value="{{ $location?->phone }}" class="form-input">
    </div>
    <div>
        <label class="form-label">Cómo se saca turno</label>
        <input type="text" name="booking_method" value="{{ $location?->booking_method }}" placeholder="ej: por WhatsApp, portal" class="form-input">
    </div>
    <div>
        <label class="form-label">Link para sacar turno</label>
        <input type="url" name="booking_url" value="{{ $location?->booking_url }}" placeholder="https://..." class="form-input">
    </div>
    <div>
        <label class="form-label">Mi obra social acá</label>
        <select name="coverage" class="form-select">
            @foreach(\App\Enums\CoverageType::cases() as $option)
                <option value="{{ $option->value }}" @selected(($location?->coverage ?? \App\Enums\CoverageType::Unknown) === $option)>{{ $option->label() }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label">Verificado el <span class="text-xs text-text-muted">(vacío = hoy)</span></label>
        <input type="date" name="coverage_verified_at" value="{{ $location?->coverage_verified_at?->format('Y-m-d') }}" class="form-input">
    </div>
    <div>
        <label class="form-label">Detalle de cobertura</label>
        <input type="text" name="coverage_note" value="{{ $location?->coverage_note }}" placeholder="ej: copago, pide autorización" class="form-input">
    </div>
    <div>
        <label class="form-label">Valor de la consulta particular</label>
        <input type="number" name="consultation_fee" value="{{ $location?->consultation_fee }}" min="0" step="0.01" class="form-input">
    </div>
</div>
