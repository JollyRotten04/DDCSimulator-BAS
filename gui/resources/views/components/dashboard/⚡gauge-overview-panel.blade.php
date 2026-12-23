<?php

use Livewire\Attributes\Reactive;
use Livewire\Component;

// Top panel of the dashboard: gauges, target temperature slider and equipment status lights
new class extends Component
{
    #[Reactive]
    public float $indoorAirTemperature;

    #[Reactive]
    public float $indoorAirCO2;

    #[Reactive]
    public float $indoorAirHumidity;

    #[Reactive]
    public float $outdoorAirTemperature;

    #[Reactive]
    public float $outdoorAirHumidity;

    #[Reactive]
    public float $supplyFanSpeed;

    #[Reactive]
    public float $targetTemperature;

    #[Reactive]
    public bool $supplyFanOn;

    #[Reactive]
    public bool $coolingValveOn;

    #[Reactive]
    public bool $damperOn;

    #[Reactive]
    public bool $humidifierOn;

    #[Reactive]
    public bool $dehumidifierOn;

    #[Reactive]
    public bool $pipeBurst;

    #[Reactive]
    public bool $pipeFrozen;

    #[Reactive]
    public bool $beltSnapped;

    // Label => [is it on, colour when on]
    public function statusLights(): array
    {
        return [
            'Supply Fan' => [$this->supplyFanOn, 'bg-green-500'],
            'Cooling Valves' => [$this->coolingValveOn, 'bg-green-500'],
            'Dampers' => [$this->damperOn, 'bg-green-500'],
            'Humidifier' => [$this->humidifierOn, 'bg-green-500'],
            'Dehumidification' => [$this->dehumidifierOn, 'bg-green-500'],
            'Pipe Burst' => [$this->pipeBurst, 'bg-red-500'],
            'Pipe Frozen' => [$this->pipeFrozen, 'bg-red-500'],
            'Belt Snapped' => [$this->beltSnapped, 'bg-red-500'],
        ];
    }
};
?>

<div class="h-fit w-full">
    <div class="relative bg-gradient-to-tr from-zinc-200 to-slate-100 dark:bg-none dark:[background:linear-gradient(to_top_right,#1F1F1F_0%,#2F2F2F_50%,#3D3D3D_100%)] w-full flex p-3 overflow-hidden shadow-lg mt-2 rounded-xl dark:shadow-xl">
        <div class="relative flex flex-1 gap-3 z-10">

            <!-- Gauges -->
            <div class="flex gap-2 overflow-hidden min-h-0 items-start self-center">
                <x-dashboard.gauge label="Indoor Temperature" reading="indoorAirTemperature" :min="60" :max="90" :limit="82.5" unit="°F" :decimals="1" />
                <x-dashboard.gauge label="Indoor CO2" reading="indoorAirCO2" :min="400" :max="4000" :limit="1000" unit=" ppm" />
                <x-dashboard.gauge label="Indoor Humidity" reading="indoorAirHumidity" :min="0" :max="100" :limit="60" unit="% RH" />
                <x-dashboard.gauge label="Outdoor Temperature" reading="outdoorAirTemperature" :min="60" :max="90" :limit="82.5" unit="°F" :decimals="1" />
                <x-dashboard.gauge label="Outdoor Humidity" reading="outdoorAirHumidity" :min="0" :max="100" :limit="60" unit="% RH" />
                <x-dashboard.gauge label="Supply Fan Speed" reading="supplyFanSpeed" :min="0" :max="100" :limit="80" unit="%" />
            </div>

            <div class="flex-1 flex flex-col">

                <!-- Target temperature slider -->
                <div
                    x-data="{
                        value: $wire.targetTemperature,
                        dragging: false,
                        min: 0,
                        max: 140,
                        step: 5,
                        isDark: document.documentElement.classList.contains('dark'),

                        get markers() {
                            let marks = [];
                            for (let i = this.min; i <= this.max; i += this.step) {
                                marks.push(i);
                            }
                            return marks;
                        },

                        init() {
                            // Follow changes made elsewhere, such as the building mode, but not while the thumb is being dragged
                            this.$watch('$wire.targetTemperature', target => { if (!this.dragging) this.value = target; });

                            const observer = new MutationObserver(() => {
                                this.isDark = document.documentElement.classList.contains('dark');
                            });

                            observer.observe(document.documentElement, {
                                attributes: true,
                                attributeFilter: ['class']
                            });
                        }
                    }"
                    class="flex flex-col items-center w-full mb-3 relative"
                >

                    <!-- THRESHOLD MARKERS -->
                    <div class="relative w-full">
                        <template x-for="threshold in [20, 40, 60, 80, 100, 120]" :key="'t-'+threshold">
                            <div
                                class="absolute top-0 w-px h-3 z-10"
                                :class="isDark ? 'bg-white' : 'bg-black'"
                                :style="`left: ${((threshold - min) / (max - min)) * 100}%`"
                            ></div>
                        </template>

                        <!-- SLIDER -->
                        <input
                            type="range"
                            :min="min"
                            :max="max"
                            step="1"
                            x-model.number="value"
                            @pointerdown="dragging = true"
                            @pointerup.window="dragging = false"
                            @input.debounce.150ms="$wire.$dispatch('change-target-temperature', { value })"
                            aria-label="Target temperature in °F"
                            class="w-full h-2 appearance-none cursor-pointer rounded-full
                                [&::-webkit-slider-thumb]:appearance-none
                                [&::-webkit-slider-thumb]:h-5
                                [&::-webkit-slider-thumb]:w-3
                                [&::-webkit-slider-thumb]:bg-white
                                [&::-webkit-slider-thumb]:rounded-sm
                                [&::-webkit-slider-thumb]:shadow-md
                                [&::-webkit-slider-thumb]:z-20
                                [&::-webkit-slider-thumb]:relative"
                            :style="`
                                background: linear-gradient(to right,
                                    #1e3a8a 0%,
                                    #1d4ed8 ${((30 - min) / (max - min)) * 100}%,
                                    #3b82f6 ${((50 - min) / (max - min)) * 100}%,
                                    #00c951 ${((70 - min) / (max - min)) * 100}%,
                                    #f97316 ${((85 - min) / (max - min)) * 100}%,
                                    #ef4444 ${((100 - min) / (max - min)) * 100}%,
                                    #f02b08 100%
                                );
                            `"
                        />
                    </div>

                    <!-- SCALE MARKERS -->
                    <div class="relative w-full mt-2">
                        <template x-for="marker in markers" :key="'m-'+marker">
                            <div
                                class="absolute flex flex-col items-center"
                                :style="`left: ${((marker - min) / (max - min)) * 100}%; transform: translateX(-50%)`"
                            >
                                <div class="w-px h-1.5" :class="isDark ? 'bg-white' : 'bg-black'"></div>
                                <span
                                    class="select-none"
                                    :class="isDark ? 'text-white' : 'text-black'"
                                    style="font-size: 8px;"
                                    x-text="marker"
                                ></span>
                            </div>
                        </template>
                    </div>

                </div>

                <!-- Equipment status lights -->
                <div class="flex-1 flex items-center justify-center p-2">
                    <div class="flex flex-1 justify-evenly">
                        @foreach ($this->statusLights() as $label => [$isOn, $color])
                            <div class="flex flex-col justify-center items-center w-12">
                                <div class="p-2 rounded-full w-8 border border-black {{ $isOn ? $color : 'bg-stone-500' }}"></div>
                                <p class="text-black select-none dark:text-white text-[0.4rem]">{{ $label }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
