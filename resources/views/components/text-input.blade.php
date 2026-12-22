@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-slate-300 text-slate-800 placeholder-slate-400 focus:border-brand-500 focus:ring-brand-500 rounded-lg shadow-sm']) }}>
