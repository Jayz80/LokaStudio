@props(['name', 'class' => ''])
<svg {{ $attributes->merge(['class' => trim('ico ' . $class)]) }} aria-hidden="true" focusable="false"><use href="#i-{{ $name }}"/></svg>
