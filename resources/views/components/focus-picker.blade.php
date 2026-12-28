@props(['selected'])

<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
    @foreach(\App\Enums\ProfileFocus::cases() as $focus)
        <label class="cursor-pointer">
            <input type="radio" name="focus" value="{{ $focus->value }}" class="peer sr-only" @checked($selected === $focus->value)>
            <span class="block h-full p-4 rounded-card border border-border-subtle bg-bg-sidebar transition-colors
                         peer-checked:border-accent-secondary peer-checked:bg-accent-secondary/10 peer-focus-visible:ring-2 peer-focus-visible:ring-accent-secondary">
                <span class="block text-sm font-semibold text-text-main">{{ $focus->label() }}</span>
                <span class="block text-xs text-text-muted mt-1">{{ $focus->description() }}</span>
            </span>
        </label>
    @endforeach
</div>
