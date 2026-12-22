<?php

use Livewire\Component;

new class extends Component
{
    public int $selectedSupplyFanMode = 0;
    public int $selectedValveControlMode = 0;
    public int $selectedDamperControlMode = 0;
    
    public array $selectedSafetyOverrideModes = []; 
    public int $selectedBuildingMode = 0;

    public float $setSupplyFanSpeed = 0;
    public float $setCoolingValvePosition = 0;
    public float $setDamperPosition = 0;

    public function mount($buildingMode, $alarms, $supplyFanSpeed, $coolingValvePosition, $damperPosition, $supplyFanMode = 0, $valveMode = 0, $damperMode = 0)
    {
        $this->selectedSupplyFanMode = $supplyFanMode;
        $this->selectedValveControlMode = $valveMode;
        $this->selectedDamperControlMode = $damperMode;
        $this->selectedBuildingMode = $buildingMode;
        $this->selectedSafetyOverrideModes = $alarms;
        $this->setSupplyFanSpeed = (float) $supplyFanSpeed;
        $this->setCoolingValvePosition = (float) $coolingValvePosition;
        $this->setDamperPosition = (float) $damperPosition;
    }

    public function updatedSetSupplyFanSpeed($value)
    {
        $this->dispatch('update-supply-fan-speed-manual', value: (float) $value);
    }

    public function updatedSetCoolingValvePosition($value)
    {
        $this->dispatch('update-cooling-valve-position-manual', value: (float) $value);
    }

    public function updatedSetDamperPosition($value)
    {
        $this->dispatch('update-damper-position-manual', value: (float) $value);
    }

    public function selectSupplyFanMode($mode) { 
        $this->selectedSupplyFanMode = $mode; 

        if($mode == 0) {
            $this->dispatch('update-control-value', 'supplyFanAuto');
        }
        else if($mode == 1) {
            $this->dispatch('update-control-value', 'supplyFanManual');
            $this->dispatch('update-supply-fan-speed-manual', value: $this->setSupplyFanSpeed);
        }
        else if ($mode == 2) {
            $this->dispatch('update-control-value', 'supplyFanOff');
        }
    }

    public function selectValveControlMode($mode) { 
        $this->selectedValveControlMode = $mode; 
        $slugs = [0 => 'Auto', 1 => 'Manual', 2 => 'Min', 3 => 'Max'];
        $this->dispatch('update-control-value', 'coolingValve' . $slugs[$mode]);
    }

    public function selectDamperControlMode($mode) { 
        $this->selectedDamperControlMode = $mode; 
        $slugs = [0 => 'Auto', 1 => 'Manual', 2 => 'Close', 3 => 'Purge'];
        $this->dispatch('update-control-value', 'dampers' . $slugs[$mode]);
    }

    public function toggleSafetyOverrideMode($mode) { 
        if (in_array($mode, $this->selectedSafetyOverrideModes)) {
            $this->selectedSafetyOverrideModes = array_diff($this->selectedSafetyOverrideModes, [$mode]);
        } else {
            $this->selectedSafetyOverrideModes[] = $mode;
        }
        $this->dispatch('change-alarms', activeAlarms: $this->selectedSafetyOverrideModes);
    }

    public function selectBuildingMode($mode) { 
        $this->selectedBuildingMode = $mode; 
        $this->dispatch('change-building-mode', $mode);
        $this->dispatch('refresh-mode', mode: $mode);
    }
};
?>

<div class="flex flex-1 h-auto max-w-xs w-full mx-auto">
    <div class="flex flex-1 flex-col shadow-2xl rounded-xl overflow-hidden">
        <div class="flex-1 relative bg-gradient-to-tr from-zinc-200 to-slate-100 dark:bg-none dark:[background:linear-gradient(to_top_right,#1F1F1F_0%,#2F2F2F_50%,#3D3D3D_100%)] p-3 w-full flex flex-col">
            <div class="flex-1 relative z-10 flex flex-col w-full">

                <p class="text-base text-black dark:text-white mx-auto flex-none select-none">Control Panel</p>
                <hr class="border-black/20 dark:border-white/20 mt-1 w-full flex-none">

                <div class="flex-1 py-1 flex flex-col w-full">
                    <div class="flex flex-1 flex-col justify-between gap-1">

                        <!-- Supply Fan HOA -->
                        <div class="flex flex-col gap-2">
                            <p class="text-[0.7rem] text-black dark:text-white select-none">Supply Fan HOA</p>
                            <div class="flex justify-between gap-2">
                                <button wire:click="selectSupplyFanMode(0)" class="{{ $selectedSupplyFanMode === 0 ? 'bg-green-500 text-white' : 'bg-[#C7C7C7] text-black' }} flex-1 p-1.5 rounded-lg text-[0.6rem] cursor-pointer transition-colors">SET</button>
                                <button wire:click="selectSupplyFanMode(1)" class="{{ $selectedSupplyFanMode === 1 ? 'bg-green-500 text-white' : 'bg-[#C7C7C7] text-black' }} flex-1 p-1.5 rounded-lg text-[0.6rem] cursor-pointer transition-colors">HOR</button>
                                <button wire:click="selectSupplyFanMode(2)" class="{{ $selectedSupplyFanMode === 2 ? 'bg-green-500 text-white' : 'bg-[#C7C7C7] text-black' }} flex-1 p-1.5 rounded-lg text-[0.6rem] cursor-pointer transition-colors">OFF</button>
                            </div>

                            @if($selectedSupplyFanMode === 1)
                                <div x-data="{ speed: @entangle('setSupplyFanSpeed').live }" class="flex flex-col items-center w-full relative mt-1">
                                    <div class="bottom-4 px-2 py-1 bg-zinc-700 text-white text-xs rounded absolute">
                                        <span x-text="speed + '%'"></span>
                                    </div>
                                    <input type="range" min="0" max="100"
                                        x-model.number="speed"
                                        class="w-full h-1 appearance-none cursor-pointer bg-zinc-600 [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:h-4 [&::-webkit-slider-thumb]:w-2 [&::-webkit-slider-thumb]:bg-zinc-300 [&::-webkit-slider-thumb]:rounded-sm"
                                        :style="`background: linear-gradient(to right, #3b82f6 0%, #3b82f6 ${speed}%, #52525b ${speed}%, #52525b 100%)`"
                                    >
                                </div>
                            @endif
                        </div>

                        <hr class="border-black/20 dark:border-white/20 mt-1 w-full flex-none">

                        <!-- Valve Control -->
                        <div class="flex flex-col gap-2">
                            <p class="text-[0.7rem] text-black dark:text-white select-none">Valve Control</p>
                            <div class="grid grid-cols-2 gap-2">
                                <button wire:click="selectValveControlMode(0)" class="{{ $selectedValveControlMode === 0 ? 'bg-green-500 text-white' : 'bg-[#C7C7C7] text-black' }} rounded-lg cursor-pointer text-[0.6rem] py-1.5 transition-colors">AUTO</button>
                                <button wire:click="selectValveControlMode(1)" class="{{ $selectedValveControlMode === 1 ? 'bg-green-500 text-white' : 'bg-[#C7C7C7] text-black' }} rounded-lg cursor-pointer text-[0.6rem] py-1.5 transition-colors">MANUAL</button>
                                <button wire:click="selectValveControlMode(2)" class="{{ $selectedValveControlMode === 2 ? 'bg-green-500 text-white' : 'bg-[#C7C7C7] text-black' }} rounded-lg cursor-pointer text-[0.6rem] py-1.5 transition-colors">MIN (0%)</button>
                                <button wire:click="selectValveControlMode(3)" class="{{ $selectedValveControlMode === 3 ? 'bg-green-500 text-white' : 'bg-[#C7C7C7] text-black' }} rounded-lg cursor-pointer text-[0.6rem] py-1.5 transition-colors">MAX (100%)</button>
                            </div>

                            @if($selectedValveControlMode === 1)
                                <div x-data="{ position: @entangle('setCoolingValvePosition').live }" class="flex flex-col items-center w-full relative mt-1">
                                    <div class="bottom-4 px-2 py-1 bg-zinc-700 text-white text-xs rounded absolute">
                                        <span x-text="position + '%'"></span>
                                    </div>
                                    <input type="range" min="0" max="100"
                                        x-model.number="position"
                                        class="w-full h-1 appearance-none cursor-pointer bg-zinc-600 [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:h-4 [&::-webkit-slider-thumb]:w-2 [&::-webkit-slider-thumb]:bg-zinc-300 [&::-webkit-slider-thumb]:rounded-sm"
                                        :style="`background: linear-gradient(to right, #3b82f6 0%, #3b82f6 ${position}%, #52525b ${position}%, #52525b 100%)`"
                                    >
                                </div>
                            @endif
                        </div>

                        <hr class="border-black/20 dark:border-white/20 mt-1 w-full flex-none">

                        <!-- Dampers Control -->
                        <div class="flex flex-col gap-2">
                            <p class="text-[0.7rem] text-black dark:text-white select-none">Dampers Control</p>
                            <div class="grid grid-cols-2 gap-2">
                                <button wire:click="selectDamperControlMode(0)" class="{{ $selectedDamperControlMode === 0 ? 'bg-green-500 text-white' : 'bg-[#C7C7C7] text-black' }} cursor-pointer rounded-lg text-[0.6rem] py-1.5 transition-colors">AUTO</button>
                                <button wire:click="selectDamperControlMode(1)" class="{{ $selectedDamperControlMode === 1 ? 'bg-green-500 text-white' : 'bg-[#C7C7C7] text-black' }} cursor-pointer rounded-lg text-[0.6rem] py-1.5 transition-colors">MANUAL</button>
                                <button wire:click="selectDamperControlMode(2)" class="{{ $selectedDamperControlMode === 2 ? 'bg-green-500 text-white' : 'bg-[#C7C7C7] text-black' }} cursor-pointer rounded-lg text-[0.6rem] py-1.5 transition-colors">CLOSE (0%)</button>
                                <button wire:click="selectDamperControlMode(3)" class="{{ $selectedDamperControlMode === 3 ? 'bg-green-500 text-white' : 'bg-[#C7C7C7] text-black' }} cursor-pointer rounded-lg text-[0.6rem] py-1.5 transition-colors">PURGE (100%)</button>
                            </div>

                            @if($selectedDamperControlMode === 1)
                                <div x-data="{ position: @entangle('setDamperPosition').live }" class="flex flex-col items-center w-full relative mt-1">
                                    <div class="bottom-4 px-2 py-1 bg-zinc-700 text-white text-xs rounded absolute">
                                        <span x-text="position + '%'"></span>
                                    </div>
                                    <input type="range" min="0" max="100"
                                        x-model.number="position"
                                        class="w-full h-1 appearance-none cursor-pointer bg-zinc-600 [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:h-4 [&::-webkit-slider-thumb]:w-2 [&::-webkit-slider-thumb]:bg-zinc-300 [&::-webkit-slider-thumb]:rounded-sm"
                                        :style="`background: linear-gradient(to right, #3b82f6 0%, #3b82f6 ${position}%, #52525b ${position}%, #52525b 100%)`"
                                    >
                                </div>
                            @endif
                        </div>

                        <hr class="border-black/20 dark:border-white/20 mt-1 w-full flex-none">

                        <!-- Safety Override -->
                        <div class="flex flex-col gap-2">
                            <p class="text-[0.7rem] text-black dark:text-white select-none">Safety Override Control</p>
                            <div class="flex flex-col gap-2">
                                <button wire:click="toggleSafetyOverrideMode(0)" class="{{ in_array(0, $selectedSafetyOverrideModes) ? 'bg-red-500 text-white' : 'bg-[#C7C7C7] text-black' }} cursor-pointer p-1.5 rounded-lg text-[0.6rem] transition-colors">SMOKE ALARM</button>
                                <button wire:click="toggleSafetyOverrideMode(1)" class="{{ in_array(1, $selectedSafetyOverrideModes) ? 'bg-yellow-500 text-white' : 'bg-[#C7C7C7] text-black' }} p-1.5 rounded-lg text-[0.6rem] transition-colors">FAN FAILURE ALARM</button>
                                <button wire:click="toggleSafetyOverrideMode(2)" class="{{ in_array(2, $selectedSafetyOverrideModes) ? 'bg-yellow-500 text-white' : 'bg-[#C7C7C7] text-black' }} p-1.5 rounded-lg text-[0.6rem] transition-colors">SENSOR FAILURE ALARM</button>
                                <button wire:click="toggleSafetyOverrideMode(3)" class="{{ in_array(3, $selectedSafetyOverrideModes) ? 'bg-yellow-500 text-white' : 'bg-[#C7C7C7] text-black' }} p-1.5 rounded-lg text-[0.6rem] transition-colors">MOLD ALARM</button>
                            </div>
                        </div>

                        <hr class="border-black/20 dark:border-white/20 mt-1 w-full flex-none">

                        <!-- Building Mode -->
                        <div class="flex flex-col gap-2">
                            <p class="text-[0.7rem] text-black dark:text-white select-none">Building Mode</p>
                            <div class="grid grid-cols-2 gap-2">
                                <button wire:click="selectBuildingMode(0)" class="{{ $selectedBuildingMode === 0 ? 'bg-green-500 text-white' : 'bg-[#C7C7C7] text-black' }} rounded-lg p-1 transition-colors">
                                    <p class="text-[0.5rem]">NORMAL</p>
                                    <p class="text-[0.4rem]">(TARGET: 72 F)</p>
                                </button>
                                <button wire:click="selectBuildingMode(1)" class="{{ $selectedBuildingMode === 1 ? 'bg-green-500 text-white' : 'bg-[#C7C7C7] text-black' }} rounded-lg p-1 transition-colors">
                                    <p class="text-[0.5rem]">SUMMER</p>
                                    <p class="text-[0.4rem]">(TARGET: 68 F)</p>
                                </button>
                                <button wire:click="selectBuildingMode(2)" class="{{ $selectedBuildingMode === 2 ? 'bg-green-500 text-white' : 'bg-[#C7C7C7] text-black' }} rounded-lg p-1 transition-colors">
                                    <p class="text-[0.5rem]">WINTER</p>
                                    <p class="text-[0.4rem]">(TARGET: 82 F)</p>
                                </button>
                                <button wire:click="selectBuildingMode(3)" class="{{ $selectedBuildingMode === 3 ? 'bg-green-500 text-white' : 'bg-[#C7C7C7] text-black' }} rounded-lg p-1 transition-colors">
                                    <p class="text-[0.5rem]">ECONOMIZER</p>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="border-black/20 dark:border-white/20 mt-1 w-full flex-none">
            </div>
        </div>
    </div>
</div>