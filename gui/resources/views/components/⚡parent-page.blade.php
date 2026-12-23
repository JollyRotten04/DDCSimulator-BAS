<?php

use Livewire\Component;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

new class extends Component {
    // Basic information for bottom panel
    public float $roomTemperature = 0;
    public float $targetTemperature = 72;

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

    // Tab Views
    public const VIEWS = ['Dashboard', 'Alarms', 'Scheduling', 'History', 'Simulator'];
    public string $currentView = 'Alarms';

    // For switching tab views
    public function switchTab(string $value)
    {
        if (in_array($value, self::VIEWS, true)) {
            $this->currentView = $value;
        }
    }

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
            $this->roomTemperature = $stats['temp'] ?? $this->roomTemperature;
            $this->indoorAirTemperature = $stats['temp'] ?? $this->indoorAirTemperature;
            $this->outdoorAirTemperature = $stats['outdoorTempF'] ?? $this->outdoorAirTemperature;
            $this->outdoorAirHumidity = $stats['outdoorHumidity'] ?? $this->outdoorAirHumidity;
            $this->indoorAirHumidity = $stats['relativeHumidity'] ?? $this->indoorAirHumidity;
            $this->indoorAirCO2 = $stats['indoorCO2Levels'] ?? $this->indoorAirCO2;
            $this->humidifierOn = $stats['humidifierOn'] ?? $this->humidifierOn;
            $this->dehumidifierOn = $stats['dehumidificationMode'] ?? $this->dehumidifierOn;
            $this->pipeBurst = $stats['pipeBurst'] ?? $this->pipeBurst;
            $this->pipeFrozen = $stats['pipeFrozen'] ?? $this->pipeFrozen;
            $this->beltSnapped = $stats['beltSnapped'] ?? $this->beltSnapped;

            $this->simulatorAlarms = array_keys(array_filter(
                array_map(fn($key) => $stats[$key] ?? false, self::ALARM_KEYS)
            ));

            // The simulator applies manual settings itself, so always show what it reports.
            // A safety alarm can stop equipment that is under manual control.
            $this->supplyFanOn = $stats['fanRunning'] ?? $this->supplyFanOn;
            $this->supplyFanSpeed = ($stats['fanSpeed'] ?? 0) * 100;
            $this->outdoorDampersPosition = $stats['outdoorDampersPosition'] ?? $this->outdoorDampersPosition;
            $this->damperOn = $this->outdoorDampersPosition > 0;
            $this->coolingValvePosition = $stats['valvePosition'] ?? $this->coolingValvePosition;
            $this->coolingValveOn = $this->coolingValvePosition > 0;
        }

        return view('components.⚡parent-page', ['stats' => $stats]);
    }

    #[On('change-target-temperature')]
    public function updateTargetTemperature($value)
    {
        $this->setTargetTemperature((float) $value);
    }

    #[On('change-building-mode')]
    public function updatedBuildingMode($value)
    {
        $this->systemMode = (int) $value;

        $this->setTargetTemperature(match ($this->systemMode) {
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

    #[On('update-control-value')]
    public function updateControlValue($control)
    {
        switch ($control) {
            // Supply Fan Modes
            case 'supplyFanOff':
                $this->supplyFanOn = false;
                $this->supplyFanSpeed = 0;
                $this->supplyFanOverride = true;
                Redis::connection()->client()->set('manualSupplyFanSpeed', 0);
                Redis::connection()->client()->set('manualSupplyFanStatus', 0);
                Redis::connection()->client()->set('manualSupplyFanOverride', 1);
                break;

            case 'supplyFanAuto':
                $this->supplyFanOverride = false;
                $this->supplyFanSpeed = 50;
                $this->supplyFanOn = true;
                Redis::connection()->client()->set('manualSupplyFanSpeed', 50);
                Redis::connection()->client()->set('manualSupplyFanStatus', 1);
                Redis::connection()->client()->set('manualSupplyFanOverride', 0);
                break;

            case 'supplyFanManual':
                // Keep override ON — render() must not stomp the slider value
                $this->supplyFanOverride = true;
                $this->supplyFanOn = true;
                Redis::connection()->client()->set('manualSupplyFanSpeed', $this->supplyFanSpeed);
                Redis::connection()->client()->set('manualSupplyFanStatus', 1);
                Redis::connection()->client()->set('manualSupplyFanOverride', 1);
                break;

            // Cooling Valve Modes
            case 'coolingValveAuto':
                $this->coolingValveOn = true;
                $this->coolingValveOverride = false;
                Redis::connection()->client()->set('manualCoolingValvePosition', $this->coolingValvePosition);
                Redis::connection()->client()->set('manualCoolingValveStatus', 0);
                Redis::connection()->client()->set('manualCoolingValveOverride', 0);
                break;

            case 'coolingValveManual':
                $this->coolingValveOn = true;
                $this->coolingValveOverride = true;
                Redis::connection()->client()->set('manualCoolingValvePosition', $this->coolingValvePosition);
                Redis::connection()->client()->set('manualCoolingValveStatus', 1);
                Redis::connection()->client()->set('manualCoolingValveOverride', 1);
                break;

            case 'coolingValveMin':
                $this->coolingValveOn = false;
                $this->coolingValvePosition = 0;
                $this->coolingValveOverride = true;
                Redis::connection()->client()->set('manualCoolingValvePosition', 0);
                Redis::connection()->client()->set('manualCoolingValveStatus', 1);
                Redis::connection()->client()->set('manualCoolingValveOverride', 1);
                break;

            case 'coolingValveMax':
                $this->coolingValveOn = true;
                $this->coolingValvePosition = 100;
                $this->coolingValveOverride = true;
                Redis::connection()->client()->set('manualCoolingValvePosition', 100);
                Redis::connection()->client()->set('manualCoolingValveStatus', 1);
                Redis::connection()->client()->set('manualCoolingValveOverride', 1);
                break;

            // Damper Modes
            case 'dampersAuto':
                $this->damperOn = true;
                $this->damperOverride = false;
                Redis::connection()->client()->set('manualOutdoorDampersPosition', $this->outdoorDampersPosition);
                Redis::connection()->client()->set('manualOutdoorDampersOverride', 0);
                break;

            case 'dampersManual':
                $this->damperOn = true;
                $this->damperOverride = true;
                Redis::connection()->client()->set('manualOutdoorDampersPosition', $this->outdoorDampersPosition);
                Redis::connection()->client()->set('manualOutdoorDampersOverride', 1);
                break;

            case 'dampersClose':
                $this->damperOn = false;
                $this->outdoorDampersPosition = 0;
                $this->damperOverride = true;
                Redis::connection()->client()->set('manualOutdoorDampersPosition', 0);
                Redis::connection()->client()->set('manualOutdoorDampersOverride', 1);
                break;

            case 'dampersPurge':
                $this->damperOn = true;
                $this->outdoorDampersPosition = 100;
                $this->damperOverride = true;
                Redis::connection()->client()->set('manualOutdoorDampersPosition', 100);
                Redis::connection()->client()->set('manualOutdoorDampersOverride', 1);
                break;
        }
    }

    #[On('update-supply-fan-speed-manual')]
    public function updateSupplyFanSpeed($value)
    {
        // Guard: only accept slider updates when actually in manual mode
        if (!$this->supplyFanOverride) {
            return;
        }

        $this->supplyFanSpeed = (float) $value;

        Redis::connection()->client()->set(
            'manualSupplyFanSpeed',
            (string) $this->supplyFanSpeed
        );

        // Log::info('Manual Fan Speed set to: ' . $this->supplyFanSpeed);
    }

    #[On('update-cooling-valve-position-manual')]
    public function updateCoolingValvePosition($value)
    {
        // Guard: only accept slider updates when actually in manual mode
        if (!$this->coolingValveOverride) {
            return;
        }

        $this->coolingValvePosition = (float) $value;

        Redis::connection()->client()->set(
            'manualCoolingValvePosition',
            (string) $this->coolingValvePosition
        );
    }

    #[On('update-damper-position-manual')]
    public function updateDamperPosition($value)
    {
        // Guard: only accept slider updates when actually in manual mode
        if (!$this->damperOverride) {
            return;
        }

        $this->outdoorDampersPosition = (float) $value;

        Redis::connection()->client()->set(
            'manualOutdoorDampersPosition',
            (string) $this->outdoorDampersPosition
        );

        // Log::info('Manual Outdoor Dampers Position set to: ' . $this->outdoorDampersPosition);
    }
};
?>

<div wire:poll.1s>
    <div class="relative bg-gradient-to-tr from-zinc-200 to-slate-100 dark:bg-none dark:[background:linear-gradient(to_top_right,#1F1F1F_0%,#2F2F2F_50%,#3D3D3D_100%)] p-4 h-screen w-screen box-border flex flex-col overflow-hidden" draggable="false">

        <!-- Header -->
        <livewire:header />

        <div class="flex flex-1 min-h-0 gap-4 mt-2">
            <div class="h-full w-6/8 flex flex-col min-h-0" draggable="false">
                <div class="flex flex-col gap-2 flex-none" draggable="false">
                    <div class="flex justify-between">
                        <p class="text-sm font-medium font-sans select-none dark:text-white" draggable="false">
                            Direct Digital Control Dashboard For Air Handling Unit
                        </p>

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
                    </div>

                    <div class="flex justify-between" draggable="false">
                        <div class="flex w-full flex-col gap-2" draggable="false">
                            <div class="flex w-full justify-between items-center" draggable="false">
                                <div class="flex gap-4 mr-8" draggable="false">
                                    <!-- <button class="p-1 rounded-md shadow-xl border border-black cursor-pointer dark:border-white" draggable="false">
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
                                    </button> -->
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- View tabs -->
                    @php
                        $tabIcons = [
                            'Dashboard' => 'M4 4h6v8H4zM14 4h6v4h-6zM14 12h6v8h-6zM4 16h6v4H4z',
                            'Alarms' => 'M6 9a6 6 0 0 1 12 0c0 6 2.5 7 2.5 7h-17S6 15 6 9M10 20a2.2 2.2 0 0 0 4 0',
                            'Scheduling' => 'M4 6h16v14H4zM4 10.5h16M8 3v4M16 3v4',
                            'History' => 'M4 12a8 8 0 1 0 2.5-5.8L4 8.5M4 4v4.5h4.5M12 8v4.5l3 1.8',
                            'Simulator' => 'M4 7h9M17 7h3M4 17h3M11 17h9M13 7a2 2 0 1 0 4 0 2 2 0 1 0-4 0M7 17a2 2 0 1 0 4 0 2 2 0 1 0-4 0',
                        ];
                    @endphp
                    <nav aria-label="Views" class="flex flex-wrap w-fit max-w-full gap-1 p-1 mt-1 rounded-xl bg-black/5 dark:bg-white/5 border border-black/10 dark:border-white/10">
                        @foreach (self::VIEWS as $view)
                            <button type="button" wire:click="switchTab('{{ $view }}')" wire:key="tab-{{ $view }}"
                                @if ($currentView === $view) aria-current="page" @endif
                                class="flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-medium select-none cursor-pointer duration-150! focus-visible:outline-2 focus-visible:outline-green-500 {{ $currentView === $view
                                    ? 'bg-white text-black shadow-md dark:bg-neutral-600 dark:text-white'
                                    : 'text-neutral-600 hover:bg-black/5 hover:text-black dark:text-neutral-300 dark:hover:bg-white/10 dark:hover:text-white' }}">
                                <svg class="h-4 w-4 flex-none {{ $currentView === $view ? 'text-green-600 dark:text-green-400' : '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="{{ $tabIcons[$view] ?? '' }}" />
                                </svg>
                                {{ $view }}
                            </button>
                        @endforeach
                    </nav>
                </div>

                <div class="flex-1 min-h-0 pt-4">
                    @switch($currentView)
                        @case('Dashboard')
                            <livewire:dashboard.dashboard-page wire:key="view-dashboard"
                                :roomTemperature="$roomTemperature"
                                :targetTemperature="$targetTemperature"
                                :indoorAirTemperature="$indoorAirTemperature"
                                :indoorAirCO2="$indoorAirCO2"
                                :indoorAirHumidity="$indoorAirHumidity"
                                :outdoorAirTemperature="$outdoorAirTemperature"
                                :outdoorAirHumidity="$outdoorAirHumidity"
                                :supplyFanSpeed="$supplyFanSpeed"
                                :outdoorDampersPosition="$outdoorDampersPosition"
                                :coolingValvePosition="$coolingValvePosition"
                                :supplyFanOn="$supplyFanOn"
                                :damperOn="$damperOn"
                                :coolingValveOn="$coolingValveOn"
                                :humidifierOn="$humidifierOn"
                                :dehumidifierOn="$dehumidifierOn"
                                :pipeBurst="$pipeBurst"
                                :pipeFrozen="$pipeFrozen"
                                :beltSnapped="$beltSnapped"
                                :systemMode="$systemMode"
                                :alarms="$alarms"
                                :simulatorAlarms="$simulatorAlarms"
                            />
                            @break

                        @case('Alarms')
                            <livewire:alarms.alarms-page wire:key="view-alarms" :stats="$stats" />
                            @break

                        {{-- Tabs without a page yet. Give each one its own @case when its component exists. --}}
                        @default
                            <p wire:key="view-{{ $currentView }}" class="mt-8 text-sm select-none text-black dark:text-white">{{ $currentView }} is not built yet.</p>
                    @endswitch
                </div>
            </div>

            <livewire:control-panel :buildingMode="$systemMode" :alarms="$alarms" :supplyFanSpeed="$supplyFanSpeed" :coolingValvePosition="$coolingValvePosition" :damperPosition="$outdoorDampersPosition" :supplyFanMode="$supplyFanMode" :valveMode="$valveMode" :damperMode="$damperMode"/>
        </div>
    </div>
</div>