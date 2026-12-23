<?php

use Livewire\Component;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Reactive;

new class extends Component {
    // Passed down by the parent page, which polls the simulator
    #[Reactive]
    public float $roomTemperature = 0;

    #[Reactive]
    public float $targetTemperature = 72;

    #[Reactive]
    public float $indoorAirTemperature = 0;

    #[Reactive]
    public float $indoorAirCO2 = 0;

    #[Reactive]
    public float $indoorAirHumidity = 0;

    #[Reactive]
    public float $outdoorAirTemperature = 0;

    #[Reactive]
    public float $outdoorAirHumidity = 0;

    #[Reactive]
    public float $supplyFanSpeed = 0;

    #[Reactive]
    public float $outdoorDampersPosition = 0;

    #[Reactive]
    public float $coolingValvePosition = 0;

    #[Reactive]
    public bool $supplyFanOn = false;

    #[Reactive]
    public bool $damperOn = false;

    #[Reactive]
    public bool $coolingValveOn = false;

    #[Reactive]
    public bool $humidifierOn = false;

    #[Reactive]
    public bool $dehumidifierOn = false;

    #[Reactive]
    public bool $pipeBurst = false;

    #[Reactive]
    public bool $pipeFrozen = false;

    #[Reactive]
    public bool $beltSnapped = false;

    #[Reactive]
    public int $systemMode = 0;

    #[Reactive]
    public array $alarms = [];

    #[Reactive]
    public array $simulatorAlarms = [];

    #[Computed]
    public function systemStatus()
    {
        $alarms = array_unique(array_merge($this->alarms, $this->simulatorAlarms));

        if (in_array(0, $alarms)) {
            return [
                'label' => 'CRITICAL: SMOKE DETECTED',
                'class' => 'bg-red-600 animate-pulse shadow-[0_0_15px_rgba(220,38,38,0.5)]'
            ];
        }

        if ($this->beltSnapped) {
            return [
                'label' => 'CRITICAL: FAN FAILURE',
                'class' => 'bg-red-600 animate-pulse shadow-[0_0_15px_rgba(220,38,38,0.5)]'
            ];
        }

        if (!empty($alarms)) {
            $labels = [];
            if (in_array(1, $alarms))
                $labels[] = 'FAN';
            if (in_array(2, $alarms))
                $labels[] = 'TEMPERATURE SENSOR';
            if (in_array(3, $alarms))
                $labels[] = 'MOLD';

            return [
                'label' => implode(' & ', $labels) . ' FAILURE ALARM',
                'class' => 'bg-yellow-500 shadow-[0_0_10px_rgba(249,115,22,0.3)]'
            ];
        }

        return [
            'label' => 'HEALTHY',
            'class' => 'bg-green-500'
        ];
    }
};
?>

<div class="h-full">
    <div class="h-full box-border flex gap-2 flex-col overflow-hidden min-h-0">

        <div class="flex justify-between">

            <p class="text-xs select-none dark:text-white" draggable="false">
                System Status:
                <span
                    class="{{ $this->systemStatus['class'] }} p-1 px-4 rounded-lg font-medium text-white transition-all duration-500 inline-block">
                    {{ $this->systemStatus['label'] }}
                </span>
            </p>

            <button type="button" wire:ignore x-data="{
                            isFullscreen: !!document.fullscreenElement,
                            toggle() {
                                const change = document.fullscreenElement
                                    ? document.exitFullscreen()
                                    : document.documentElement.requestFullscreen();
                                    change.catch(error => console.warn('Could not change fullscreen mode:', error));
                                }
                            }" x-show="document.fullscreenEnabled" x-on:click="toggle()"
                x-on:fullscreenchange.document="isFullscreen = !!document.fullscreenElement"
                x-bind:aria-label="isFullscreen ? 'Exit fullscreen' : 'Enter fullscreen'"
                x-bind:title="isFullscreen ? 'Exit fullscreen' : 'Enter fullscreen'"
                class="p-1 rounded-md shadow-xl border border-black cursor-pointer text-black dark:border-white dark:text-white"
                draggable="false">
                <svg class="h-4 w-4 select-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path x-show="!isFullscreen" d="M3 9V3h6M15 3h6v6M21 15v6h-6M9 21H3v-6" />
                    <path x-show="isFullscreen" style="display: none" d="M9 3v6H3M21 9h-6V3M15 21v-6h6M3 15h6v6" />
                </svg>
            </button>
        </div>

        @php
            // The speed setting stays above 0 when the belt snaps, but the fan is not turning
            $actualFanSpeed = $supplyFanOn ? $supplyFanSpeed : 0;
        @endphp

        <livewire:dashboard.gauge-overview-panel wire:key="gauges" :$indoorAirTemperature :$indoorAirCO2 :$indoorAirHumidity
            :$outdoorAirTemperature :$outdoorAirHumidity :supplyFanSpeed="$actualFanSpeed" :$targetTemperature
            :$supplyFanOn :$coolingValveOn :$damperOn :$humidifierOn :$dehumidifierOn
            :$pipeBurst :$pipeFrozen :$beltSnapped />

        <livewire:dashboard.ahu-3d-model wire:key="ahu-model" :supplyFanSpeed="$actualFanSpeed" :$outdoorDampersPosition
            :$coolingValvePosition />

        <livewire:dashboard.bottom-overview-panel wire:key="summary" :roomTemp="$roomTemperature"
            :targetTemp="$targetTemperature" :buildingMode="$systemMode" />
    </div>
</div>
