{{-- FreshHarvest brand mark: uploaded logo when set, emerald leaf fallback otherwise. --}}
@props(['class' => 'h-10 w-10'])

@php($logoUrl = \App\Models\Setting::logoUrl())

@if ($logoUrl)
    <img src="{{ $logoUrl }}" alt="{{ \App\Models\Setting::shopName() }}" {{ $attributes->merge(['class' => $class.' rounded-lg object-contain bg-white']) }}>
@else
    <span {{ $attributes->merge(['class' => $class.' inline-flex items-center justify-center rounded-xl bg-gradient-to-br from-brand-600 to-accent-500 text-white shrink-0']) }} aria-hidden="true">
        <svg class="h-3/5 w-3/5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>
    </span>
@endif
