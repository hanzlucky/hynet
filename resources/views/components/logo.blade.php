@props(['class' => 'h-8 w-8'])
<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 32 32" fill="none" aria-hidden="true">
    <rect width="32" height="32" rx="8" class="fill-brand-600"/>
    <path d="M9 8v16M23 8v16M9 16h14" stroke="white" stroke-width="3" stroke-linecap="round"/>
    <circle cx="16" cy="16" r="2.5" fill="white"/>
</svg>
