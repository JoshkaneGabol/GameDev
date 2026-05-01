{{-- Reusable Button Style --}}
@props(['type' => 'button'])
<button type="{{ $type }}" {{ $attributes->merge(['class' => 'ui-btn']) }}>
    {{ $slot }}
</button>
