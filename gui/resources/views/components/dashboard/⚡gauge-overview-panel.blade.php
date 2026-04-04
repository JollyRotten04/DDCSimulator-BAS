<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="h-fit w-full">
    <div class="relative bg-gradient-to-tr from-zinc-200 to-slate-100 dark:bg-none dark:[background:linear-gradient(to_top_right,#1F1F1F_0%,#2F2F2F_50%,#3D3D3D_100%)] w-full flex p-3 overflow-hidden shadow-lg mt-2 rounded-xl dark:shadow-xl">
        <div class="relative flex flex-1 gap-3 z-10">

            <!-- Gauges -->
            <div class="flex gap-2 overflow-hidden min-h-0 items-center">
                <livewire:dashboard.gauges.indoor-temperature />
                <livewire:dashboard.gauges.indoor-co2 />
                <livewire:dashboard.gauges.indoor-humidity />
                <livewire:dashboard.gauges.outdoor-temperature />
                <livewire:dashboard.gauges.outdoor-humidity />
                <livewire:dashboard.gauges.supply-fan-speed />
            </div>

            <!-- Alarms and Temperature Target Slider -->
            <div class="flex-1 flex flex-col">

                <!-- Temperature Target Slider -->
                <div class="">
                    <livewire:dashboard.sliders.temperature-target-slider />
                </div>

                <!-- Alarms -->
                <div class="flex-1 flex items-center justify-center p-2">
                    <livewire:dashboard.alarms />
                </div>
            </div>
        </div>
    </div>
</div>