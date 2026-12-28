@php
    $selected = old('specialties', $doctor?->specialtyList() ?? []);
    $suggested = config('specialties');
    $others = implode(', ', array_diff($selected, $suggested));
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label class="form-label">Nombre <span class="text-accent-primary">*</span></label>
        <input type="text" name="name" value="{{ old('name', $doctor?->name) }}" placeholder="ej: Dra. Ana Ruiz" required class="form-input">
    </div>
    <div>
        <label class="form-label">Relación</label>
        <select name="status" class="form-select">
            @foreach(\App\Enums\DoctorStatus::cases() as $option)
                <option value="{{ $option->value }}" @selected(old('status', $doctor?->status->value) === $option->value)>{{ $option->label() }}</option>
            @endforeach
        </select>
    </div>

    <fieldset class="sm:col-span-2">
        <legend class="form-label">Especialidades <span class="text-xs text-text-muted">(hasta 4)</span></legend>
        <div class="flex flex-wrap gap-2 mb-2">
            @foreach($suggested as $option)
                <label class="cursor-pointer">
                    <input type="checkbox" name="specialties[]" value="{{ $option }}" class="peer sr-only" @checked(in_array($option, $selected, true))>
                    <span class="inline-block px-3 py-1 rounded-full text-xs border border-border-subtle text-text-muted
                                 peer-checked:border-accent-secondary peer-checked:bg-accent-secondary/10 peer-checked:text-accent-secondary
                                 peer-focus-visible:ring-2 peer-focus-visible:ring-accent-secondary">{{ $option }}</span>
                </label>
            @endforeach
        </div>
        <input type="text" name="other_specialties" value="{{ old('other_specialties', $others) }}" placeholder="Otras, separadas por coma" class="form-input">
    </fieldset>

    <div>
        <label class="form-label">Teléfono</label>
        <input type="text" name="phone" value="{{ old('phone', $doctor?->phone) }}" class="form-input">
    </div>
    <div>
        <label class="form-label">WhatsApp <span class="text-xs text-text-muted">(con código de país)</span></label>
        <input type="text" name="whatsapp" value="{{ old('whatsapp', $doctor?->whatsapp) }}" placeholder="+54 9 11 1234-5678" class="form-input">
    </div>
    <div>
        <label class="form-label">Email</label>
        <input type="email" name="email" value="{{ old('email', $doctor?->email) }}" class="form-input">
    </div>
    <div>
        <label class="form-label">Web</label>
        <input type="url" name="website" value="{{ old('website', $doctor?->website) }}" placeholder="https://..." class="form-input">
    </div>
    <div>
        <label class="form-label">Matrícula</label>
        <input type="text" name="license_number" value="{{ old('license_number', $doctor?->license_number) }}" class="form-input">
    </div>
    <div>
        <label class="form-label">Quién me lo recomendó</label>
        <input type="text" name="referred_by" value="{{ old('referred_by', $doctor?->referred_by) }}" class="form-input">
    </div>
    <div class="sm:col-span-2">
        <label class="form-label">Notas privadas</label>
        <textarea name="notes" rows="2" maxlength="1000" class="form-input resize-none">{{ old('notes', $doctor?->notes) }}</textarea>
    </div>
</div>
