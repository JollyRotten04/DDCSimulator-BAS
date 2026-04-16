<?php

use Livewire\Component;
use Livewire\Attributes\On;

new class extends Component
{
    public bool $supplyFanOn = true;
    public bool $damperOn = true;
    public bool $coolingValveOn = true;
    public bool $humidifierOn = false;
    public bool $dehumifierOn = false;
    public bool $pipeBurst = false;
    public bool $pipeFrozen = false;
    public bool $beltSnapped = true;
    
    #[On('fetch-alarms')]
    public function fetchAlarms($supplyFanOn, $damperOn, $coolingValveOn, $humidifierOn, $dehumifierOn, $pipeBurst, $pipeFrozen, $beltSnapped){
        $this->supplyFanOn = $supplyFanOn;
        $this->damperOn = $damperOn;
        $this->coolingValveOn = $coolingValveOn;
        $this->humidifierOn = $humidifierOn;
        $this->dehumifierOn = $dehumifierOn;
        $this->pipeBurst = $pipeBurst;
        $this->pipeFrozen = $pipeFrozen;
        $this->beltSnapped = $beltSnapped;
    }
}
?>

<div class="flex flex-1 justify-evenly">

    <!-- Supply Fan -->
    <div class="flex flex-col justify-center items-center w-12">
        <div class="p-2 rounded-full w-8 border border-black {{ $supplyFanOn ? 'bg-green-500' : 'bg-stone-500' }}"></div>
        <p class="text-black select-none dark:text-white text-[0.4rem]">Supply Fan</p>
    </div>

    <!-- Dampers -->
    <div class="flex flex-col justify-center items-center w-12">
        <div class="p-2 rounded-full w-8 border border-black {{ $damperOn ? 'bg-green-500' : 'bg-stone-500' }}"></div>
        <p class="text-black select-none dark:text-white text-[0.4rem]">Dampers</p>
    </div>

    <!-- Cooling Valves -->
    <div class="flex flex-col justify-center items-center w-12">
        <div class="p-2 rounded-full w-8 border border-black {{ $coolingValveOn ? 'bg-green-500' : 'bg-stone-500' }}"></div>
        <p class="text-black select-none dark:text-white text-[0.4rem]">Cooling Valves</p>
    </div>

    <!-- Humidifier -->
    <div class="flex flex-col justify-center items-center w-12">
        <div class="p-2 rounded-full w-8 border border-black {{ $humidifierOn ? 'bg-green-500' : 'bg-stone-500' }}"></div>
        <p class="text-black select-none dark:text-white text-[0.4rem]">Humidifier</p>
    </div>

    <!-- Dehumidification Mode -->
    <div class="flex flex-col justify-center items-center w-12">
        <div class="p-2 rounded-full w-8 border border-black {{ $dehumifierOn ? 'bg-green-500' : 'bg-stone-500' }}"></div>
        <p class="text-black select-none dark:text-white text-[0.4rem]">Dehumidification</p>
    </div>

    <!-- Pipe Burst -->
    <div class="flex flex-col justify-center items-center w-12">
        <div class="p-2 rounded-full w-8 border border-black {{ $pipeBurst ? 'bg-red-500' : 'bg-stone-500' }}"></div>
        <p class="text-black select-none dark:text-white text-[0.4rem]">Pipe Burst</p>
    </div>

    <!-- Pipe Frozen -->
    <div class="flex flex-col justify-center items-center w-12">
        <div class="p-2 rounded-full w-8 border border-black {{ $pipeFrozen ? 'bg-red-500' : 'bg-stone-500' }}"></div>
        <p class="text-black select-none dark:text-white text-[0.4rem]">Pipe Frozen</p>
    </div>

    <!-- Belt Snapped -->
    <div class="flex flex-col justify-center items-center w-12">
        <div class="p-2 rounded-full w-8 border border-black {{ $beltSnapped ? 'bg-red-500' : 'bg-stone-500' }}"></div>
        <p class="text-black select-none dark:text-white text-[0.4rem]">Belt Snapped</p>
    </div>

</div>