@props(['direction' => 'right', 'class' => 'size-3.5'])

@if ($direction === 'up-right')
    <svg {{ $attributes->merge(['class' => $class.' shrink-0 transition-transform duration-300 group-hover:translate-x-0.5 group-hover:-translate-y-0.5']) }} fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M17 7H8.5M17 7v8.5"/>
    </svg>
@elseif ($direction === 'left')
    <svg {{ $attributes->merge(['class' => $class.' shrink-0 transition-transform duration-300 group-hover:-translate-x-0.5']) }} fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/>
    </svg>
@else
    <svg {{ $attributes->merge(['class' => $class.' shrink-0 transition-transform duration-300 group-hover:translate-x-0.5']) }} fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
    </svg>
@endif
