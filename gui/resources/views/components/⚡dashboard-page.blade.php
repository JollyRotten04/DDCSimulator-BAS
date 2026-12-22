<?php

use Livewire\Component;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

new class extends Component
{
    // Basic information for bottom panel
    public float $roomTemperature = 0;
    public float $targetTemperature = 72;
    public float $temperatureTargetSliderValue = 0;

    // Gauges for overview
    public float $indoorAirTemperature = 0;
    public float $indoorAirCO2 = 0;
    public float $indoorAirHumidity = 0;
    public float $outdoorAirTemperature = 0;
    public float $outdoorAirHumidity = 0;
    public float $supplyFanSpeed = 0;
    public float $outdoorDampersPosition = 0;
    public float $coolingValvePosition = 0;

    // Component Status
    public bool $supplyFanOn = false;
    public bool $damperOn = false;
    public bool $coolingValveOn = false;
    public bool $humidifierOn = false;
    public bool $dehumidifierOn = false;
    public bool $pipeBurst = false;
    public bool $pipeFrozen = false;
    public bool $beltSnapped = false;

    // Manual override flags — slider updates are only accepted while these are on
    public bool $supplyFanOverride = false;
    public bool $damperOverride = false;
    public bool $coolingValveOverride = false;

    // System mode and alarms
    public int $systemMode = 0;
    public array $alarms = [];          // Alarms switched on from the control panel
    public array $simulatorAlarms = []; // Alarms reported by the simulator

    // Redis keys of the control panel alarms, indexed by alarm number
    private const ALARM_KEYS = ['smokeAlarm', 'fanFailureAlarm', 'sensorFailureAlarm', 'moldAlarm'];

    // Control panel modes (indexes match the buttons)
    public int $supplyFanMode = 0;
    public int $valveMode = 0;
    public int $damperMode = 0;

    // Start from the settings the simulator is already using, so a page reload does not misreport them
    public function mount()
    {
        try {
            $redis = Redis::connection()->client();

            $this->targetTemperature = (float) ($redis->get('manualTargetTemp') ?: 72);

            foreach (self::ALARM_KEYS as $index => $key) {
                if ($redis->get($key)) {
                    $this->alarms[] = $index;
                }
            }

            if ($redis->get('manualSupplyFanOverride')) {
                $this->supplyFanOverride = true;
                $this->supplyFanOn = (bool) $redis->get('manualSupplyFanStatus');
                $this->supplyFanSpeed = (float) $redis->get('manualSupplyFanSpeed');
                $this->supplyFanMode = $this->supplyFanOn ? 1 : 2;
            }

            if ($redis->get('manualCoolingValveOverride')) {
                $this->coolingValveOverride = true;
                $this->coolingValvePosition = (float) $redis->get('manualCoolingValvePosition');
                $this->coolingValveOn = $this->coolingValvePosition > 0;
                $this->valveMode = $this->positionMode($this->coolingValvePosition);
            }

            if ($redis->get('manualOutdoorDampersOverride')) {
                $this->damperOverride = true;
                $this->outdoorDampersPosition = (float) $redis->get('manualOutdoorDampersPosition');
                $this->damperOn = $this->outdoorDampersPosition > 0;
                $this->damperMode = $this->positionMode($this->outdoorDampersPosition);
            }
        } catch (\Throwable $e) {
            Log::warning('Could not read control settings from Redis: ' . $e->getMessage());
        }
    }

    // 1 = manual, 2 = fully closed, 3 = fully open
    private function positionMode(float $position): int
    {
        return match (true) {
            $position <= 0 => 2,
            $position >= 100 => 3,
            default => 1,
        };
    }

    private function setTargetTemperature(float $value): void
    {
        $this->targetTemperature = $value;
        Redis::connection()->client()->set('manualTargetTemp', (string) $value);
    }

    public function render()
    {
        $stats = Cache::get('ahu_stats');

        if ($stats) {
            // These are never manually controlled — always sync from cache
            $this->roomTemperature       = $stats['temp']                 ?? $this->roomTemperature;
            $this->indoorAirTemperature  = $stats['temp']                 ?? $this->indoorAirTemperature;
            $this->outdoorAirTemperature = $stats['outdoorTempF']         ?? $this->outdoorAirTemperature;
            $this->outdoorAirHumidity    = $stats['outdoorHumidity']      ?? $this->outdoorAirHumidity;
            $this->indoorAirHumidity     = $stats['relativeHumidity']     ?? $this->indoorAirHumidity;
            $this->indoorAirCO2          = $stats['indoorCO2Levels']      ?? $this->indoorAirCO2;
            $this->humidifierOn          = $stats['humidifierOn']         ?? $this->humidifierOn;
            $this->dehumidifierOn        = $stats['dehumidificationMode'] ?? $this->dehumidifierOn;
            $this->pipeBurst             = $stats['pipeBurst']            ?? $this->pipeBurst;
            $this->pipeFrozen            = $stats['pipeFrozen']           ?? $this->pipeFrozen;
            $this->beltSnapped           = $stats['beltSnapped']          ?? $this->beltSnapped;

            $this->simulatorAlarms = array_keys(array_filter(
                array_map(fn ($key) => $stats[$key] ?? false, self::ALARM_KEYS)
            ));

            // The simulator applies manual settings itself, so always show what it reports.
            // A safety alarm can stop equipment that is under manual control.
            $this->supplyFanOn            = $stats['fanRunning'] ?? $this->supplyFanOn;
            $this->supplyFanSpeed         = ($stats['fanSpeed'] ?? 0) * 100;
            $this->outdoorDampersPosition = $stats['outdoorDampersPosition'] ?? $this->outdoorDampersPosition;
            $this->damperOn               = $this->outdoorDampersPosition > 0;
            $this->coolingValvePosition   = $stats['valvePosition'] ?? $this->coolingValvePosition;
            $this->coolingValveOn         = $this->coolingValvePosition > 0;

            $this->dispatch(
                'fetch-alarms',
                supplyFanOn: $this->supplyFanOn,
                damperOn: $this->damperOn,
                coolingValveOn: $this->coolingValveOn,
                humidifierOn: $this->humidifierOn,
                dehumidifierOn: $this->dehumidifierOn,
                pipeBurst: $this->pipeBurst,
                pipeFrozen: $this->pipeFrozen,
                beltSnapped: $this->beltSnapped
            );
            $this->dispatch('update-indoor-co2', $this->indoorAirCO2);
            $this->dispatch('update-indoor-humidity', $this->indoorAirHumidity);
            $this->dispatch('update-indoor-temperature', $this->indoorAirTemperature);
            $this->dispatch('update-outdoor-humidity', $this->outdoorAirHumidity);
            $this->dispatch('update-outdoor-temperature', $this->outdoorAirTemperature);
            $this->dispatch('update-supply-fan-speed', $this->supplyFanSpeed, $this->supplyFanOn);
            $this->dispatch('ahu-model-data-update', $this->supplyFanSpeed, $this->outdoorDampersPosition, $this->coolingValvePosition);
        }

        return view('components.⚡dashboard-page');
    }

    #[On('change-target-temperature')]
    public function updatedTemperatureTargetSliderValue($value)
    {
        $this->setTargetTemperature((float) $value);
    }

    #[On('change-building-mode')]
    public function updatedBuildingMode($value)
    {
        $this->systemMode = (int)$value;

        $this->setTargetTemperature(match($this->systemMode) {
            0 => 72.0,
            1 => 68.0,
            2 => 82.0,
            3 => 76.0,
            default => 72.0
        });
    }

    #[On('change-alarms')]
    public function updateAlarms($activeAlarms)
    {
        $this->alarms = array_values($activeAlarms);

        foreach (self::ALARM_KEYS as $index => $key) {
            Redis::connection()->client()->set($key, in_array($index, $this->alarms) ? 1 : 0);
        }
    }

    #[On('component-status-update')]
    public function updateComponentStatus($supplyFanOn, $damperOn, $coolingValveOn, $humidifierOn, $dehumidifierOn, $pipeBurst, $pipeFrozen, $beltSnapped)
    {
        $this->supplyFanOn    = $supplyFanOn;
        $this->damperOn       = $damperOn;
        $this->coolingValveOn = $coolingValveOn;
        $this->humidifierOn   = $humidifierOn;
        $this->dehumidifierOn = $dehumidifierOn;
        $this->pipeBurst      = $pipeBurst;
        $this->pipeFrozen     = $pipeFrozen;
        $this->beltSnapped    = $beltSnapped;
    }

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
            if (in_array(1, $alarms)) $labels[] = 'FAN';
            if (in_array(2, $alarms)) $labels[] = 'TEMPERATURE SENSOR';
            if (in_array(3, $alarms)) $labels[] = 'MOLD';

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

    #[On('update-control-value')]
    public function updateControlValue($control)
    {
        switch ($control) {
            // Supply Fan Modes
            case 'supplyFanOff':
                $this->supplyFanOn       = false;
                $this->supplyFanSpeed    = 0;
                $this->supplyFanOverride = true;
                Redis::connection()->client()->set('manualSupplyFanSpeed', 0);
                Redis::connection()->client()->set('manualSupplyFanStatus', 0);
                Redis::connection()->client()->set('manualSupplyFanOverride', 1);
                $this->dispatch('update-supply-fan-speed', 0, false);
                break;

            case 'supplyFanAuto':
                $this->supplyFanOverride = false;
                $this->supplyFanSpeed = 50;
                $this->supplyFanOn = true;
                Redis::connection()->client()->set('manualSupplyFanSpeed', 50);
                Redis::connection()->client()->set('manualSupplyFanStatus', 1);
                Redis::connection()->client()->set('manualSupplyFanOverride', 0);
                $this->dispatch('update-supply-fan-speed', $this->supplyFanSpeed, true);
                break;

            case 'supplyFanManual':
                // Keep override ON — render() must not stomp the slider value
                $this->supplyFanOverride = true;
                $this->supplyFanOn = true;
                Redis::connection()->client()->set('manualSupplyFanSpeed', $this->supplyFanSpeed);
                Redis::connection()->client()->set('manualSupplyFanStatus', 1);
                Redis::connection()->client()->set('manualSupplyFanOverride', 1);
                $this->dispatch('update-supply-fan-speed', $this->supplyFanSpeed, true);
                break;

            // Cooling Valve Modes
            case 'coolingValveAuto':
                $this->coolingValveOn       = true;
                $this->coolingValveOverride = false;
                Redis::connection()->client()->set('manualCoolingValvePosition', $this->coolingValvePosition);
                Redis::connection()->client()->set('manualCoolingValveStatus', 0);
                Redis::connection()->client()->set('manualCoolingValveOverride', 0);
                break;

            case 'coolingValveManual':
                $this->coolingValveOn       = true;
                $this->coolingValveOverride = true;
                Redis::connection()->client()->set('manualCoolingValvePosition', $this->coolingValvePosition);
                Redis::connection()->client()->set('manualCoolingValveStatus', 1);
                Redis::connection()->client()->set('manualCoolingValveOverride', 1);
                break;

            case 'coolingValveMin':
                $this->coolingValveOn       = false;
                $this->coolingValvePosition = 0;
                $this->coolingValveOverride = true;
                Redis::connection()->client()->set('manualCoolingValvePosition', 0);
                Redis::connection()->client()->set('manualCoolingValveStatus', 1);
                Redis::connection()->client()->set('manualCoolingValveOverride', 1);
                break;

            case 'coolingValveMax':
                $this->coolingValveOn       = true;
                $this->coolingValvePosition = 100;
                $this->coolingValveOverride = true;
                Redis::connection()->client()->set('manualCoolingValvePosition', 100);
                Redis::connection()->client()->set('manualCoolingValveStatus', 1);
                Redis::connection()->client()->set('manualCoolingValveOverride', 1);
                break;

            // Damper Modes
            case 'dampersAuto':
                $this->damperOn       = true;
                $this->damperOverride = false;
                Redis::connection()->client()->set('manualOutdoorDampersPosition', $this->outdoorDampersPosition);
                Redis::connection()->client()->set('manualOutdoorDampersOverride', 0);
                break;

            case 'dampersManual':
                $this->damperOn       = true;
                $this->damperOverride = true;
                Redis::connection()->client()->set('manualOutdoorDampersPosition', $this->outdoorDampersPosition);
                Redis::connection()->client()->set('manualOutdoorDampersOverride', 1);
                break;

            case 'dampersClose':
                $this->damperOn               = false;
                $this->outdoorDampersPosition = 0;
                $this->damperOverride         = true;
                Redis::connection()->client()->set('manualOutdoorDampersPosition', 0);
                Redis::connection()->client()->set('manualOutdoorDampersOverride', 1);
                break;

            case 'dampersPurge':
                $this->damperOn               = true;
                $this->outdoorDampersPosition = 100;
                $this->damperOverride         = true;
                Redis::connection()->client()->set('manualOutdoorDampersPosition', 100);
                Redis::connection()->client()->set('manualOutdoorDampersOverride', 1);
                break;
        }

        $this->broadcastAhuState();
    }

    protected function broadcastAhuState()
    {
        $this->dispatch(
            'fetch-alarms',
            supplyFanOn: $this->supplyFanOn,
            damperOn: $this->damperOn,
            coolingValveOn: $this->coolingValveOn,
            humidifierOn: $this->humidifierOn,
            dehumidifierOn: $this->dehumidifierOn,
            pipeBurst: $this->pipeBurst,
            pipeFrozen: $this->pipeFrozen,
            beltSnapped: $this->beltSnapped
        );
    }

    #[On('update-supply-fan-speed-manual')]
    public function updateSupplyFanSpeed($value)
    {
        // Guard: only accept slider updates when actually in manual mode
        if (!$this->supplyFanOverride) {
            return;
        }

        $this->supplyFanSpeed = (float)$value;

        Redis::connection()->client()->set(
            'manualSupplyFanSpeed',
            (string)$this->supplyFanSpeed
        );

        // Log::info('Manual Fan Speed set to: ' . $this->supplyFanSpeed);

        $this->dispatch(
            'ahu-model-data-update',
            $this->supplyFanSpeed,
            $this->outdoorDampersPosition,
            $this->coolingValvePosition
        );
    }

    #[On('update-cooling-valve-position-manual')]
    public function updateCoolingValvePosition($value)
    {
        // Guard: only accept slider updates when actually in manual mode
        if (!$this->coolingValveOverride) {
            return;
        }

        $this->coolingValvePosition = (float)$value;

        Redis::connection()->client()->set(
            'manualCoolingValvePosition',
            (string)$this->coolingValvePosition
        );

        $this->dispatch(
            'ahu-model-data-update',
            $this->supplyFanSpeed,
            $this->outdoorDampersPosition,
            $this->coolingValvePosition,
        );
    }

    #[On('update-damper-position-manual')]
    public function updateDamperPosition($value)
    {
        // Guard: only accept slider updates when actually in manual mode
        if (!$this->damperOverride) {
            return;
        }

        $this->outdoorDampersPosition = (float)$value;

        Redis::connection()->client()->set(
            'manualOutdoorDampersPosition',
            (string)$this->outdoorDampersPosition
        );

        // Log::info('Manual Outdoor Dampers Position set to: ' . $this->outdoorDampersPosition);

        $this->dispatch(
            'ahu-model-data-update',
            $this->supplyFanSpeed,
            $this->outdoorDampersPosition,
            $this->coolingValvePosition,
        );
    }

    #[On('refresh-dashboard')]
    public function refresh() {}
};
?>

<div wire:poll.1s>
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

                                    <button
                                        type="button"
                                        wire:ignore
                                        x-data="{
                                            isFullscreen: !!document.fullscreenElement,
                                            toggle() {
                                                const change = document.fullscreenElement
                                                    ? document.exitFullscreen()
                                                    : document.documentElement.requestFullscreen();
                                                change.catch(error => console.warn('Could not change fullscreen mode:', error));
                                            }
                                        }"
                                        x-show="document.fullscreenEnabled"
                                        x-on:click="toggle()"
                                        x-on:fullscreenchange.document="isFullscreen = !!document.fullscreenElement"
                                        x-bind:aria-label="isFullscreen ? 'Exit fullscreen' : 'Enter fullscreen'"
                                        x-bind:title="isFullscreen ? 'Exit fullscreen' : 'Enter fullscreen'"
                                        class="p-1 rounded-md shadow-xl border border-black cursor-pointer text-black dark:border-white dark:text-white"
                                        draggable="false"
                                    >
                                        <svg class="h-4 w-4 select-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path x-show="!isFullscreen" d="M3 9V3h6M15 3h6v6M21 15v6h-6M9 21H3v-6" />
                                            <path x-show="isFullscreen" style="display: none" d="M9 3v6H3M21 9h-6V3M15 21v-6h6M3 15h6v6" />
                                        </svg>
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
                        :targetTemp="$targetTemperature"
                        :supplyFanOn="$supplyFanOn"
                        :damperOn="$damperOn"
                        :coolingValveOn="$coolingValveOn"
                        :humidifierOn="$humidifierOn"
                        :dehumidifierOn="$dehumidifierOn"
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

            <livewire:dashboard.control-panel :buildingMode="$systemMode" :alarms="$alarms" :supplyFanSpeed="$supplyFanSpeed" :coolingValvePosition="$coolingValvePosition" :damperPosition="$outdoorDampersPosition" :supplyFanMode="$supplyFanMode" :valveMode="$valveMode" :damperMode="$damperMode"/>
        </div>
    </div>
</div>