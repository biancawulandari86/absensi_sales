@props(['active' => false])

<a data-nav-item {{ $attributes->class(['glass-nav-active' => $active]) }} @if($active) aria-current="page" @endif>
    {{ $slot }}
</a>
