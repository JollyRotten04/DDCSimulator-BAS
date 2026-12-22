<?php

use Livewire\Component;

new class extends Component
{
    public float $indoorAirTemperature = 0;
    public float $indoorAirCO2 = 0;
    public float $indoorAirHumidity = 0;
    public float $outdoorAirTemperature = 0;
    public float $outdoorAirHumidity = 0;
    public float $supplyFanSpeed = 0;
    public float $targetTemperature = 72;

    public function mount($indoorTemp, $indoorCO2, $indoorHumidity, $outdoorTemp, $outdoorHumidity, $supplyFanSpeed, $targetTemp = 72)
    {
        $this->indoorAirTemperature = $indoorTemp;
        $this->indoorAirCO2 = $indoorCO2;
        $this->indoorAirHumidity = $indoorHumidity;
        $this->outdoorAirTemperature = $outdoorTemp;
        $this->outdoorAirHumidity = $outdoorHumidity;
        $this->supplyFanSpeed = $supplyFanSpeed;
        $this->targetTemperature = $targetTemp;
    }
};
?>

<div class="h-fit w-full">
    <div class="relative bg-gradient-to-tr from-zinc-200 to-slate-100 dark:bg-none dark:[background:linear-gradient(to_top_right,#1F1F1F_0%,#2F2F2F_50%,#3D3D3D_100%)] w-full flex p-3 overflow-hidden shadow-lg mt-2 rounded-xl dark:shadow-xl">
        <div class="relative flex flex-1 gap-3 z-10">

            <!-- Gauges -->
            <div class="flex gap-2 overflow-hidden min-h-0 items-start self-center">
                <livewire:dashboard.gauges.indoor-temperature :value="$indoorAirTemperature" />
                <livewire:dashboard.gauges.indoor-co2 :value="$indoorAirCO2" />
                <livewire:dashboard.gauges.indoor-humidity :value="$indoorAirHumidity" />
                <livewire:dashboard.gauges.outdoor-temperature :value="$outdoorAirTemperature" />
                <livewire:dashboard.gauges.outdoor-humidity :value="$outdoorAirHumidity" />
                <livewire:dashboard.gauges.supply-fan-speed :value="$supplyFanSpeed" />
            </div>

            <!-- Alarms and Temperature Target Slider -->
            <div class="flex-1 flex flex-col">

                <!-- Temperature Target Slider -->
                <div class="">
                    <livewire:dashboard.sliders.temperature-target-slider :temperatureTargetSliderValue="$targetTemperature" />
                </div>

                <!-- Alarms -->
                <div class="flex-1 flex items-center justify-center p-2">
                    <livewire:dashboard.alarms />
                </div>
            </div>
        </div>
    </div>
</div>