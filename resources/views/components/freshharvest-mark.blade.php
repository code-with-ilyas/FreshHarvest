{{-- FreshHarvest brand mark: uploaded logo when set, gold nut fallback otherwise. --}}
@props(['class' => 'h-10 w-10'])

@php($logoUrl = \App\Models\Setting::logoUrl())

@if ($logoUrl)
    <img src="{{ $logoUrl }}" alt="{{ \App\Models\Setting::shopName() }}" {{ $attributes->merge(['class' => $class.' rounded-lg object-contain bg-white']) }}>
@else
    <span {{ $attributes->merge(['class' => $class.' inline-flex items-center justify-center rounded-xl bg-gradient-to-br from-brand-600 to-accent-500 text-white shrink-0']) }} aria-hidden="true">
        <svg class="h-3/5 w-3/5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2c3 3.5 4.5 7 4 11-.4 4-2 7-4 7s-3.6-3-4-7c-.5-4 1-7.5 4-11Z"/><path d="M12 6v11"/></svg>
    </span>
@endif
