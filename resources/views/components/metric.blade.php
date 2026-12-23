@props(['value', 'label', 'tone' => null])
<div {{ $attributes->class(['kp-metric', 'is-'.$tone => $tone && $value > 0]) }}>
    <span class="kp-metric-value" data-count="{{ $value }}">{{ number_format($value) }}</span>
    <span class="kp-metric-label">{{ $label }}</span>
</div>
