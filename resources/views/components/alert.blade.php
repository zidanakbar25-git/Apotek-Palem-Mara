@props([
    'variant' => 'info',
    'icon' => null,
])

@php
    $variantClass = match ($variant) {
        'success' => 'alert-success',
        'warning' => 'alert-warning',
        'danger' => 'alert-danger',
        default => 'alert-info',
    };

    $iconName = $icon ?? match ($variant) {
        'success' => 'check',
        'warning', 'danger' => 'alert',
        default => 'shield',
    };
@endphp

<div {{ $attributes->merge(['class' => "alert-banner {$variantClass}", 'role' => 'alert']) }}>
    <x-icon :name="$iconName" :size="16" class="mt-0.5" />
    <div>{{ $slot }}</div>
</div>
