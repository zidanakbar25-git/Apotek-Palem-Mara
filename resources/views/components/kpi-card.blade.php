@props([
    'label',
    'value',
    'sub' => null,
    'icon' => 'chart',
    'tone' => 'success',
])

@php
    $iconToneStyle = match ($tone) {
        'tint' => 'background: var(--color-tint); color: var(--color-primary-ink);',
        'warning' => 'background: var(--color-warning-bg); color: var(--color-warning);',
        'danger' => 'background: var(--color-danger-bg); color: var(--color-danger);',
        'info' => 'background: var(--color-info-bg); color: var(--color-info);',
        default => 'background: var(--color-success-bg); color: var(--color-success);',
    };
@endphp

<div {{ $attributes->merge(['class' => 'card kpi-card']) }}>
    <div class="kpi-top">
        <span>{{ $label }}</span>
        <span class="kpi-icon" style="{{ $iconToneStyle }}">
            <x-icon :name="$icon" :size="16" />
        </span>
    </div>
    <div class="kpi-val">{{ $value }}</div>
    @if ($sub)
        <div class="kpi-sub">{{ $sub }}</div>
    @endif
</div>
