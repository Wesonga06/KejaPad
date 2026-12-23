@props(['label', 'tone' => null])
<div class="kp-detail">
    <dt>{{ $label }}</dt>
    <dd @class(['text-'.$tone => $tone])>{{ $slot }}</dd>
</div>
