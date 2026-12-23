<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div>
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
</div>