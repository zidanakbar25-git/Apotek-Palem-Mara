@props([
    'variant' => 'sidebar',
])

@if ($variant === 'login')
    <div {{ $attributes->merge(['class' => 'login-brand-mark']) }}>
        <svg width="32" height="32" viewBox="0 0 40 40" fill="none" aria-hidden="true">
            <path d="M11 15H29C28.2 19.2 24.7 22 20 22C15.3 22 11.8 19.2 11 15Z" fill="#0F8A43" />
            <rect x="18.6" y="21" width="2.8" height="9.5" rx="1.2" fill="#0F8A43" />
            <path d="M14 30.5H26" stroke="#0F8A43" stroke-width="2.6" stroke-linecap="round" />
            <path
                d="M22.5 9.5C19.5 8.5 16.8 10.5 17.5 12.8C18.2 15.1 23.2 15.5 23.2 18.2C23.2 20.5 17.5 21.2 17.5 24.2C17.5 26 20 27 22.5 26.5"
                stroke="#0B6B34" stroke-width="2.2" stroke-linecap="round" />
            <circle cx="22.8" cy="9.6" r="1.4" fill="#0B6B34" />
        </svg>
    </div>
@else
    <svg {{ $attributes->merge(['class' => 'shrink-0']) }} width="36" height="36" viewBox="0 0 40 40" fill="none" aria-hidden="true">
        <rect width="40" height="40" rx="10" fill="#F6FAF7" stroke="#D8E4DD" />
        <path d="M11 15H29C28.2 19.2 24.7 22 20 22C15.3 22 11.8 19.2 11 15Z" fill="#0F8A43" />
        <rect x="18.6" y="21" width="2.8" height="9.5" rx="1.2" fill="#0F8A43" />
        <path d="M14 30.5H26" stroke="#0F8A43" stroke-width="2.6" stroke-linecap="round" />
        <path
            d="M22.5 9.5C19.5 8.5 16.8 10.5 17.5 12.8C18.2 15.1 23.2 15.5 23.2 18.2C23.2 20.5 17.5 21.2 17.5 24.2C17.5 26 20 27 22.5 26.5"
            stroke="#0B6B34" stroke-width="2.2" stroke-linecap="round" />
        <circle cx="22.8" cy="9.6" r="1.4" fill="#0B6B34" />
    </svg>
@endif
