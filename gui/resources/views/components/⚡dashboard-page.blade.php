<?php

use Livewire\Component;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;

new class extends Component
{
    // Basic information for bottom panel
    public float $roomTemperature = 86 ;
    public float $targetTemperature = 0;
    public float $temperatureTargetSliderValue = 0;

    // Gauges for overview
    public float $indoorAirTemperature = 71;
    public float $indoorAirCO2 = 800;
    public float $indoorAirHumidity = 42;
    public float $outdoorAirTemperature = 97;
    public float $outdoorAirHumidity = 52;
    public float $supplyFanSpeed = 79;
    // public float $returnAirTemperature = 0;
    // public float $supplyAirHumidity = 0;
    // public float $returnAirHumidity = 0;

    // Component Status
    public bool $supplyFanOn = true;
    public bool $damperOn = true;
    public bool $coolingValveOn = true;
    public bool $humidifierOn = false;
    public bool $dehumifierOn = false;
    public bool $pipeBurst = false;
    public bool $pipeFrozen = false;
    public bool $beltSnapped = true;

    // System mode and alarms
    public int $systemMode = 0; // 0 = Normal, 1 = Summer, 2 = Winter, 3 = Economy
    public array $alarms = []; // Stores active alarm indices

    public function mount()
    {
        $this->dispatch(
            'fetch-alarms', 
            supplyFanOn: $this->supplyFanOn, 
            damperOn: $this->damperOn, 
            coolingValveOn: $this->coolingValveOn, 
            humidifierOn: $this->humidifierOn, 
            dehumifierOn: $this->dehumifierOn, 
            pipeBurst: $this->pipeBurst, 
            pipeFrozen: $this->pipeFrozen, 
            beltSnapped: $this->beltSnapped);
    }

    #[On('change-target-temperature')]
    public function updatedTemperatureTargetSliderValue($value)
    {
        $this->targetTemperature = $value;
    }

    #[On('change-building-mode')]
    public function updatedBuildingMode($value)
    {
        $this->systemMode = $value;
    }

    #[On('change-alarms')]
    public function updateAlarms($activeAlarms)
    {
        $this->alarms = $activeAlarms;
    }

    #[Computed]
    public function systemStatus()
    {
        if (in_array(0, $this->alarms)) {
            return [
                'label' => 'CRITICAL: SMOKE DETECTED',
                'class' => 'bg-red-600 animate-pulse shadow-[0_0_15px_rgba(220,38,38,0.5)]'
            ];
        }

        if (!empty($this->alarms)) {
            $labels = [];
            
            if (in_array(1, $this->alarms)) $labels[] = 'FAN';
            if (in_array(2, $this->alarms)) $labels[] = 'TEMPERATURE SENSOR';
            if (in_array(3, $this->alarms)) $labels[] = 'MOLD';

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

    #[On('refresh-dashboard')]
    public function refresh($mode = null) {}
};
?>

<div>
    <div class="relative bg-gradient-to-tr from-zinc-200 to-slate-100 dark:bg-none dark:[background:linear-gradient(to_top_right,#1F1F1F_0%,#2F2F2F_50%,#3D3D3D_100%)] p-4 h-screen w-screen box-border flex flex-col overflow-hidden" draggable="false">

        <div class="flex justify-between flex-none">
            <div class="flex text-center items-center" draggable="false">
                <div class="dark:hidden">
                    <img src="{{ asset('images/logoBAS 1.svg') }}" draggable="false" class="h-12 w-12 select-none" alt="">
                </div>
                <div class="hidden dark:block">
                    <img src="{{ asset('images/logoBASWhiteIcon.svg') }}" draggable="false" class="h-12 w-12 select-none" alt="">
                </div>
                <p class="kanit-light text-xs select-none dark:text-white" draggable="false">Quantum Solutions</p>
            </div>

            <button id="theme-toggle" class="select-none cursor-pointer">
                <div class="dark:hidden">
                    <img src="{{ asset('images/nightModeIcon.svg') }}" class="h-4 w-4 select-none" draggable="false" alt="">
                </div>
                <div class="hidden dark:block">
                    <img src="{{ asset('images/nightModeWhiteIcon.svg') }}" class="h-4 w-4 select-none" draggable="false" alt="">
                </div>
            </button>
        </div>

        <div class="flex flex-1 min-h-0 gap-4 mt-2">
            <div class="h-full w-6/8 flex flex-col min-h-0" draggable="false">

                <div class="flex flex-col gap-2 flex-none" draggable="false">
                    <p class="text-sm font-medium font-sans select-none dark:text-white" draggable="false">
                        Direct Digital Control Dashboard For Air Handling Unit
                    </p>

                    <div class="flex justify-between" draggable="false">
                        <div class="flex w-full flex-col gap-2" draggable="false">
                            
                            <div x-data="{ 
                                    dateTime: '',
                                    updateTime() {
                                        const now = new Date();
                                        const options = { 
                                            month: 'short', day: 'numeric', year: 'numeric', 
                                            weekday: 'long', hour: '2-digit', minute: '2-digit', 
                                            second: '2-digit', hour12: true 
                                        };
                                        this.dateTime = now.toLocaleString('en-US', options);
                                    }
                                }" 
                                x-init="updateTime(); setInterval(() => updateTime(), 1000)"
                            >
                                <p class="text-xs select-none dark:text-white" x-text="dateTime" draggable="false"></p>
                            </div>

                            <div class="flex w-full justify-between items-center" draggable="false">
                                <p class="text-xs select-none dark:text-white" draggable="false">
                                    System Status: 
                                    <span class="{{ $this->systemStatus['class'] }} p-1 px-4 rounded-lg font-medium text-white transition-all duration-500 inline-block">
                                        {{ $this->systemStatus['label'] }}
                                    </span>
                                </p>

                                <div class="flex gap-4 mr-8" draggable="false">
                                    <button class="p-1 rounded-md shadow-xl border border-black cursor-pointer dark:border-white" draggable="false">
                                        <div class="dark:hidden">
                                            <img src="{{ asset('images/scheduleIcon.svg') }}" draggable="false" class="h-4 w-4 select-none" alt="Scheduling">
                                        </div>
                                        <div class="hidden dark:block">
                                            <img src="{{ asset('images/scheduleIconWhite.svg') }}" draggable="false" class="h-4 w-4 select-none" alt="Scheduling">
                                        </div>
                                    </button>

                                    <button class="p-1 rounded-md shadow-xl border border-black cursor-pointer dark:border-white" draggable="false">
                                        <div class="dark:hidden">
                                            <img src="{{ asset('images/historyIcon.svg') }}" draggable="false" class="h-4 w-4 select-none" alt="History">
                                        </div>
                                        <div class="hidden dark:block">
                                            <img src="{{ asset('images/historyIconWhite.svg') }}" draggable="false" class="h-4 w-4 select-none" alt="History">
                                        </div>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex-1 flex gap-2 flex-col overflow-hidden min-h-0 mt-2">
                    <livewire:dashboard.gauge-overview-panel 
                        :indoorTemp="$indoorAirTemperature" 
                        :indoorCO2="$indoorAirCO2" 
                        :indoorHumidity="$indoorAirHumidity" 
                        :outdoorTemp="$outdoorAirTemperature" 
                        :outdoorHumidity="$outdoorAirHumidity" 
                        :supplyFanSpeed="$supplyFanSpeed" 
                        :supplyFanOn="$supplyFanOn"
                        :damperOn="$damperOn"
                        :coolingValveOn="$coolingValveOn"
                        :humidifierOn="$humidifierOn"
                        :dehumifierOn="$dehumifierOn"
                        :pipeBurst="$pipeBurst"
                        :pipeFrozen="$pipeFrozen"
                        :beltSnapped="$beltSnapped"    
                    />
                    <livewire:dashboard.cad-model-view />
                    <livewire:dashboard.bottom-overview-panel 
                        :roomTemp="$roomTemperature" 
                        :targetTemp="$targetTemperature"
                        :buildingMode="$systemMode"
                        :key="'bottom-panel-'.$targetTemperature"
                    />
                </div>
            </div>

            <livewire:dashboard.control-panel :buildingMode="$systemMode" :alarms="$alarms" />
        </div>
    </div>
</div>