@use('App\Support\Ui')
@php
    // Garis tanda di tengah = stok minimum; penuh = dua kali minimum.
    [$state, $label] = $qty <= 0 ? ['out', 'Habis'] : ($min > 0 && $qty <= $min ? ['low', 'Menipis'] : ['safe', 'Aman']);
    $fill = $min > 0 ? min(100, $qty / ($min * 2) * 100) : ($qty > 0 ? 100 : 0);
@endphp
<div class="level {{ $state }}">
    <div class="gauge {{ $min > 0 ? 'has-min' : '' }}" aria-hidden="true"><i style="width: {{ round($fill, 1) }}%"></i></div>
    <span class="tag">{{ $label }}</span>
    @if ($min > 0)<small>min. {{ Ui::num($min) }}</small>@endif
</div>
