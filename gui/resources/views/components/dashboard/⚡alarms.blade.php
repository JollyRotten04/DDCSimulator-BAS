<?php

use Livewire\Component;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Log;

new class extends Component
{
    public bool $supplyFanOn;
    public bool $damperOn;
    public bool $coolingValveOn;
    public bool $humidifierOn;
    public bool $dehumidifierOn;
    public bool $pipeBurst;
    public bool $pipeFrozen;
    public bool $beltSnapped;
    
    #[On('fetch-alarms')]
    public function fetchAlarms($supplyFanOn, $damperOn, $coolingValveOn, $humidifierOn, $dehumidifierOn, $pipeBurst, $pipeFrozen, $beltSnapped) {

        // dump('fetch-alarms event received with data: ', [
        //     'supplyFanOn' => $supplyFanOn,
        // ]);
        $this->supplyFanOn = $supplyFanOn;
        $this->damperOn = $damperOn;
        $this->coolingValveOn = $coolingValveOn;
        $this->humidifierOn = $humidifierOn;
        $this->dehumidifierOn = $dehumidifierOn;
        $this->pipeBurst = $pipeBurst;
        $this->pipeFrozen = $pipeFrozen;
        $this->beltSnapped = $beltSnapped;
    }

    #[On('ahu-alarm-update')]
    public function handleUpdate($temp) {
        $this->supplyFanOn = $temp;

        // Log::info("Received AHU alarm update: supplyFanOn = " . ($this->supplyFanOn ? 'ON' : 'OFF'));
    }

    public function mount()
    {
        // $this->supplyFanOn = $supplyFanOn;
        // $this->damperOn = $damperOn;
        // $this->coolingValveOn = $coolingValveOn;
        // $this->humidifierOn = $humidifierOn;
        // $this->dehumifierOn = $dehumifierOn;
        // $this->pipeBurst = $pipeBurst;
        // $this->pipeFrozen = $pipeFrozen;
        // $this->beltSnapped = $beltSnapped;

        // dump(
        //     $supplyFanOn,
        // );
    }
}
?>

<div class="flex flex-1 justify-evenly">

    <!-- Supply Fan -->
    <div class="flex flex-col justify-center items-center w-12">
        <div class="p-2 rounded-full w-8 border border-black {{ $supplyFanOn ? 'bg-green-500' : 'bg-stone-500' }}"></div>
        <p class="text-black select-none dark:text-white text-[0.4rem]">Supply Fan</p>
    </div>

    <!-- Cooling Valves -->
    <div class="flex flex-col justify-center items-center w-12">
        <div class="p-2 rounded-full w-8 border border-black {{ $coolingValveOn ? 'bg-green-500' : 'bg-stone-500' }}"></div>
        <p class="text-black select-none dark:text-white text-[0.4rem]">Cooling Valves</p>
    </div>

    <!-- Dampers -->
    <div class="flex flex-col justify-center items-center w-12">
        <div class="p-2 rounded-full w-8 border border-black {{ $damperOn ? 'bg-green-500' : 'bg-stone-500' }}"></div>
        <p class="text-black select-none dark:text-white text-[0.4rem]">Dampers</p>
    </div>

    <!-- Humidifier -->
    <div class="flex flex-col justify-center items-center w-12">
        <div class="p-2 rounded-full w-8 border border-black {{ $humidifierOn ? 'bg-green-500' : 'bg-stone-500' }}"></div>
        <p class="text-black select-none dark:text-white text-[0.4rem]">Humidifier</p>
    </div>

    <!-- Dehumidification Mode -->
    <div class="flex flex-col justify-center items-center w-12">
        <div class="p-2 rounded-full w-8 border border-black {{ $dehumidifierOn ? 'bg-green-500' : 'bg-stone-500' }}"></div>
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