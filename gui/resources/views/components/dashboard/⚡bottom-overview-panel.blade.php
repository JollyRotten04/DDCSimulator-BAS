<?php

use Livewire\Component;
use Livewire\Attributes\Reactive;

new class extends Component
{
    #[Reactive]
    public float $roomTemp;

    #[Reactive]
    public float $targetTemp;

    #[Reactive]
    public int $buildingMode;

    /**
     * Logic for TARGET Temperature (Absolute Scale)
     * Tells us if the setpoint is objectively low or high.
     */
    public function getTargetTempClass($temp): string
    {
        if ($temp <= 64) return 'bg-blue-800';   // Too Low
        if ($temp <= 69) return 'bg-blue-400';   // Slightly Colder
        if ($temp <= 75) return 'bg-green-500';  // Ideal
        if ($temp <= 79) return 'bg-yellow-500'; // Slightly Above
        return 'bg-red-500';                     // 80 and Above
    }

    /**
     * Logic for ROOM Temperature (Relative Scale)
     * tells us if the room is successfully reaching the target.
     */
    public function getRoomTempClass($temp): string
    {
        $diff = $temp - $this->targetTemp;

        if ($diff <= -3) return 'bg-blue-800';   // Way under target
        if ($diff < - 1.5) return 'bg-blue-400';  // Slightly under target
        if ($diff <= 1.5) return 'bg-green-500'; // On target (Deadband)
        if ($diff <= 3) return 'bg-yellow-500';  // Slightly over target
        return 'bg-red-500';                     // Way over target
    }
};
?>

<div class="shadow-lg">
    <div class="relative bg-gradient-to-tr from-zinc-200 to-slate-100 dark:bg-none dark:[background:linear-gradient(to_top_right,#1F1F1F_0%,#2F2F2F_50%,#3D3D3D_100%)] p-4 w-full flex rounded-xl justify-evenly flex-none">
        <div class="relative z-10 flex justify-evenly w-full">
            
            <p class="text-xs dark:text-white select-none">
                Room Temp: [ 
                <span class="font-semibold px-2 py-0.5 rounded-md text-white transition-colors duration-500 {{ $this->getRoomTempClass($roomTemp) }}">
                    {{ number_format($roomTemp, 1) }} F
                </span> ]
            </p>

            <p class="text-xs dark:text-white select-none">
                Target Temp: [ 
                <span class="font-semibold px-2 py-1 rounded-md text-white transition-colors duration-500 {{ $this->getTargetTempClass($targetTemp) }}">
                    {{ number_format($targetTemp, 1) }} F
                </span> ]
            </p>  

            <p class="text-xs dark:text-white select-none">
                Mode: [
                <span class="px-2 py-1 rounded-md text-white font-semibold mx-1 uppercase t-semibold bg-green-500">
                    {{ ['Normal', 'Summer', 'Winter', 'Economy'][$buildingMode] ?? 'Unknown' }}
                </span>]
            </p>
        </div>
    </div>
</div>