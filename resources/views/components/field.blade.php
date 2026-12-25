@props(['name', 'label'])
<label class="field" wire:key="field-{{ $name }}">
    <span>{{ $label }}</span>
    <input wire:key="input-{{ $name }}" wire:model="{{ $name }}" {{ $attributes->merge(['type' => 'text']) }}>
    @error($name) <small class="error" role="alert">{{ $message }}</small> @enderror
</label>
