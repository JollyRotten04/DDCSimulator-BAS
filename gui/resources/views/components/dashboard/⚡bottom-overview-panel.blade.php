<?php

use Illuminate\Validation\Rules\In;
use Livewire\Component;
use Livewire\Attributes\On;

new class extends Component
{
    public float $roomTemperature;
    public float $targetTemperature;
    public int $buildingMode;

    public function mount($roomTemp, $targetTemp, $buildingMode)
    {
        $this->roomTemperature = $roomTemp;
        $this->targetTemperature = $targetTemp;
        $this->buildingMode = $buildingMode;
    }

    public function getTempClass($temp): string
    {
        $temp = (int) $temp;

        if ($temp <= 64) {
            return 'bg-blue-800';
        } 

        elseif ($temp >= 64 && $temp <= 71) {
            return 'bg-blue-400';
        } 
        
        elseif ($temp >= 71 && $temp <= 76) {
            return 'bg-green-500';
        } 
        
        elseif ($temp >= 77 && $temp <= 84) {
            return 'bg-yellow-500';
        } 
        
        else {
            return 'bg-red-500';
        }
    }

    #[On('refresh-mode')]
    public function refresh($mode = null) 
    {
        if ($mode !== null) {
            $this->buildingMode = $mode;
        }
    }
};
?>

<div class="shadow-lg">
    <div class="relative bg-gradient-to-tr from-zinc-200 to-slate-100 dark:bg-none dark:[background:linear-gradient(to_top_right,#1F1F1F_0%,#2F2F2F_50%,#3D3D3D_100%)] p-4 w-full flex rounded-xl justify-evenly flex-none">
        <div class="relative z-10 flex justify-evenly w-full">
            <p class="text-xs dark:text-white select-none">Room Temperature: [ <span class="font-semibold px-2 py-0.5 rounded-md text-white transition-colors duration-500 {{ $this->getTempClass($this->roomTemperature) }}"> {{ $this->roomTemperature ?? 0 }} F</span> ]</p>
            <p class="text-xs dark:text-white select-none">Target Temperature: [ <span class="font-semibold px-2 py-1 rounded-md text-white transition-colors duration-500 {{ $this->getTempClass($this->targetTemperature) }}"> {{ $this->targetTemperature ?? 0 }} F</span> ]</p>  
            <p class="text-xs dark:text-white select-none">Mode: [<span class="px-2 py-1 bg-green-500 rounded-md text-white font-semibold mx-1">
                @switch($this->buildingMode)
                    @case(0)
                        NORMAL
                        @break
                    @case(1)
                        SUMMER
                        @break
                    @case(2)
                        WINTER
                        @break
                    @case(3)
                        ECONOMY
                        @break
                @endswitch
            </span>]</p>
        </div>
    </div>
</div>