<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="flex-1 flex flex-col gap-4 overflow-hidden min-h-0 shadow-lg rounded-xl dark:shadow-xl" >
    <div class="relative bg-gradient-to-tr from-zinc-200 to-slate-100 dark:bg-none dark:[background:linear-gradient(to_top_right,#1F1F1F_0%,#2F2F2F_50%,#3D3D3D_100%)] flex-1 w-full">

        <div class="relative z-10 h-full w-full">
           
            <livewire:dashboard.models.ahu-3d-model />
        </div>
    </div>
</div>

