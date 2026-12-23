@php
    $blocks = [
        ['x' => 20, 'w' => 96, 'h' => 150, 'cols' => 3, 'fill' => '#0D5B60', 'lit' => [2, 7, 9]],
        ['x' => 128, 'w' => 120, 'h' => 232, 'cols' => 4, 'fill' => '#0B4A50', 'lit' => [1, 6, 11, 12, 17]],
        ['x' => 260, 'w' => 92, 'h' => 182, 'cols' => 3, 'fill' => '#0D5B60', 'lit' => [0, 4, 11]],
        ['x' => 364, 'w' => 128, 'h' => 122, 'cols' => 4, 'fill' => '#0B4A50', 'lit' => [3, 5]],
    ];
@endphp
<svg class="kp-skyline" viewBox="0 0 512 260" fill="none" aria-hidden="true">
    @foreach($blocks as $block)
        <path fill="{{ $block['fill'] }}" d="M{{ $block['x'] }} 260V{{ 260 - $block['h'] + 12 }}a12 12 0 0 1 12-12h{{ $block['w'] - 24 }}a12 12 0 0 1 12 12v{{ $block['h'] - 12 }}z"/>
        @php($rows = intdiv($block['h'] - 34, 30))
        @for($i = 0; $i < $rows * $block['cols']; $i++)
            <rect x="{{ $block['x'] + 15 + ($i % $block['cols']) * (($block['w'] - 30 - 12) / ($block['cols'] - 1)) }}"
                  y="{{ 260 - $block['h'] + 20 + intdiv($i, $block['cols']) * 30 }}"
                  width="12" height="17" rx="3"
                  fill="{{ in_array($i, $block['lit'], true) ? '#D6F26B' : '#06343A' }}"/>
        @endfor
    @endforeach
</svg>
