@props(['label', 'value', 'icon' => 'bar-chart', 'tone' => 'blue', 'valueId' => null])
<div class="metric">
    <span class="metric-icon metric-{{ $tone }}" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
    <div style="min-width:0"><span class="metric-caption">{{ $label }}</span><strong class="metric-value" @if($valueId) id="{{ $valueId }}" @endif>{{ $value }}</strong></div>
</div>
