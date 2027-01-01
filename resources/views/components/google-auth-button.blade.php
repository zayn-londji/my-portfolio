@props([
    'label' => 'Continuer avec Google',
])

<a
    href="{{ route('auth.google.redirect') }}"
    {{ $attributes->merge([
        'class' => 'w-full inline-flex items-center justify-center gap-3 px-5 py-3.5 rounded-full bg-white hover:bg-[#f7f7ed] border border-black/[0.12] hover:border-[#2563eb] text-[#0d1118] text-sm font-semibold shadow-sm transition-all',
    ]) }}
>
    <svg class="size-4.5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
        <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.51h6.47a5.53 5.53 0 0 1-2.4 3.63v3h3.88c2.27-2.09 3.54-5.17 3.54-8.87Z"/>
        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.94-2.9l-3.88-3c-1.08.72-2.45 1.15-4.06 1.15-3.12 0-5.77-2.11-6.72-4.95H1.28v3.1A12 12 0 0 0 12 24Z"/>
        <path fill="#FBBC05" d="M5.28 14.3a7.2 7.2 0 0 1 0-4.6V6.6H1.28a12 12 0 0 0 0 10.8l4-3.1Z"/>
        <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.28 6.6l4 3.1C6.23 6.86 8.88 4.75 12 4.75Z"/>
    </svg>
    <span>{{ $label }}</span>
</a>
