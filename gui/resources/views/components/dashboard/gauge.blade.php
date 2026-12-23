{{--
    One gauge. Display only, so it is a plain Blade component: use it as <x-dashboard.gauge>.
    "reading" is the name of the property it shows on the Livewire component around it.
    The drawing code is in resources/js/gauge.js.
--}}
@props(['label', 'reading', 'min', 'max', 'limit', 'unit', 'decimals' => 0])

<div class="flex flex-col items-center gap-2">
    <div wire:ignore
        x-data="gauge(@js(['min' => $min, 'max' => $max, 'limit' => $limit, 'unit' => $unit, 'decimals' => $decimals]))"
        x-effect="show($wire.{{ $reading }})"
        class="overflow-hidden shadow-2xl border-2 rounded-md bg-[#2f3032] border-stone-400 relative">
        <div x-ref="chart" id="{{ $reading }}-gauge" class="flex select-none justify-center w-14 h-11"></div>
        <canvas x-ref="overlay" class="absolute inset-0 pointer-events-none" width="56" height="44"></canvas>
    </div>

    <p class="text-black select-none dark:text-white text-[0.4rem] text-center uppercase">{{ $label }}</p>
</div>
