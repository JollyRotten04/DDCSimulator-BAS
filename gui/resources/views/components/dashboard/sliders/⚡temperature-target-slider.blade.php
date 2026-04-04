<?php

use Livewire\Component;

new class extends Component
{
    public float $temperatureTargetSliderValue = 50;

    public function updateSliderValue($value)
    {
        $this->temperatureTargetSliderValue = (float) $value;
        $this->dispatch('change-target-temperature', $value);
    }
};
?>

<div>
    <div 
        x-data="{
            value: {{ $temperatureTargetSliderValue }},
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
                :step="step"
                x-model.number="value"
                @input.debounce.150ms="$wire.updateSliderValue(value)"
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
                        red 0%,
                        orange ${((20 - min) / (max - min)) * 100}%,
                        yellow ${((40 - min) / (max - min)) * 100}%,
                        green ${((60 - min) / (max - min)) * 100}%,
                        blue ${((80 - min) / (max - min)) * 100}%,
                        indigo ${((100 - min) / (max - min)) * 100}%,
                        violet ${((120 - min) / (max - min)) * 100}%,
                        violet 100%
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
</div>