{{-- User avatar: uploaded photo when set, emerald initials fallback. --}}
@props(['user', 'class' => 'h-9 w-9 text-sm'])

@if ($user->avatarUrl())
    <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}"
         {{ $attributes->merge(['class' => $class.' rounded-full object-cover ring-2 ring-brand-100 shrink-0']) }}>
@else
    <span {{ $attributes->merge(['class' => $class.' rounded-full bg-gradient-to-br from-brand-600 to-accent-500 text-white flex items-center justify-center font-semibold shrink-0']) }}
          aria-hidden="true">{{ $user->initials() }}</span>
@endif
