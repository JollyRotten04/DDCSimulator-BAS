<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

    @vite('resources/css/app.css')
    <title>Document</title>
</head>
<body>
    
    <div class="p-4 h-screen w-screen box-border gap-4 flex flex-col bg-white overflow-hidden
    bg-gradient-to-tr from-zinc-200 to-slate-100 
    dark:from-transparent dark:to-transparent
    dark:bg-[linear-gradient(to_top_right,#1F1F1F_0%,#2F2F2F_50%,#3D3D3D_100%)]" 
    draggable="false">

        <div class="flex justify-between flex-none">

            <div class="flex text-center items-center" draggable="false">

                <div class="dark:hidden">
                    <img src="{{ asset('images/logoBAS 1.svg') }}" draggable="false" class="h-12 w-12 select-none" alt="">
                </div>

                <div class="hidden dark:block">
                    <img src="{{ asset('images/logoBASWhiteIcon.svg') }}" draggable="false" class="h-12 w-12 select-none" alt="">
                </div> 

                <p class="kanit-light select-none dark:text-white" draggable="false">Quantum Solutions</p>
            </div>

            <button id="theme-toggle" class="select-none cursor-pointer">

                <div class="dark:hidden">
                    <img src="{{ asset('images/nightModeIcon.svg') }}" class="h-4 w-4 sleect-none" draggable="false" alt="">
                </div>

                <div class="hidden dark:block">
                    <img src="{{ asset('images/nightModeWhiteIcon.svg') }}" class="h-4 w-4 sleect-none" draggable="false" alt="">
                </div>
            </button>
        </div>

        <div class="flex flex-1 min-h-0 gap-4">

            <div class="h-full w-6/8 flex flex-col min-h-0" draggable="false">

                <div class="flex flex-col gap-2 flex-none" draggable="false">
                    <p class="text-base font-medium font-sans select-none dark:text-white" draggable="false">Direct Digital Control Dashboard For Air Handling Unit</p>

                    <div class="flex justify-between" draggable="false">
                        <div class="flex w-full flex-col gap-2" draggable="false">
                            <p class="text-sm select-none dark:text-white" draggable="false">{{ now()->format('M j, Y l h:i:s A') }}</p>

                            <div class="flex w-full justify-between" draggable="false">

                                <p class="text-sm select-none dark:text-white" draggable="false">System Status: <span class="bg-green-500 p-1 px-4 rounded-lg font-medium text-white">HEALTHY</span></p>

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

                <div class="flex-1 flex flex-col gap-4 overflow-hidden min-h-0">

                    <div class="flex-1 w-full shadow-lg bg-gradient-to-tr from-zinc-200 to-slate-100 rounded-xl mt-4 dark:from-zinc-200 dark:to-slate-100 dark:bg-[linear-gradient(to_top_right,#1F1F1F_0%,#2F2F2F_50%,#3D3D3D_100%)] dark:shadow-xl">


                    </div>

                    <div class="p-4 w-full shadow-lg bg-gradient-to-tr from-zinc-200 to-slate-100 rounded-xl flex justify-evenly flex-none dark:from-zinc-200 dark:to-slate-100 dark:bg-[linear-gradient(to_top_right,#1F1F1F_0%,#2F2F2F_50%,#3D3D3D_100%)]">

                        <p class="text-sm dark:text-white select-none">Room Temperature: [<span> F</span>]</p>

                        <p class="text-sm dark:text-white select-none">Target: [<span> F</span>]</p>

                        <p class="text-sm dark:text-white select-none">Mode: [<span></span>]</p>
                    </div>
                </div>
            </div>

            <div class="flex flex-1 flex-col h-full overflow-hidden min-h-0">
                
                <div class="p-3 h-full w-full shadow-xl bg-gradient-to-tr overflow-hidden from-zinc-200 to-slate-100 rounded-xl flex flex-col dark:from-zinc-200 dark:to-slate-100 dark:bg-[linear-gradient(to_top_right,#1F1F1F_0%,#2F2F2F_30%,#3D3D3D_100%)]">

                    <p class="text-base text-black dark:text-white mx-auto flex-none select-none">Control Panel</p>

                    <hr class="text-black dark:text-white mt-1 w-full flex-none">

                    <div class="flex-1 overflow-y-auto min-h-0 py-1">

                        <div class="flex flex-col gap-1">

                            <!-- Supply Fan HOA Options -->
                            <div class="flex flex-col gap-2">

                                <p class="text-[0.7rem] text-black dark:text-white select-none">Supply Fan HOA</p>

                                <div class="flex justify-between gap-2">

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none">SET</button>

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none">HOR</button>

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none">OFF</button>
                                </div>
                            </div>

                            <!-- Valve Controls Option -->
                            <div class="flex flex-col gap-1">

                                <p class="text-[0.7rem] text-black dark:text-white select-none">Valve Control</p>

                                <div class="grid grid-cols-2 gap-2">

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none">AUTO</button>

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none">MANUAL</button>

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none">MIN (0%)</button>

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none">MAX (100%)</button>
                                </div>
                                
                                <div x-data="{ value: 50, showValue: false }" class="flex flex-col items-center w-full max-w-xs p-2 relative">
                                    <div x-show="showValue" x-transition.opacity.duration.300ms class="bottom-4 px-2 py-1 bg-zinc-700 text-white text-xs font-sans rounded absolute">
                                        <span x-text="value + '%'" class="select-none"></span>
                                    </div>

                                    <input 
                                        type="range" 
                                        min="0" 
                                        max="100" 
                                        x-model="value"
                                        @mousedown="showValue = true" @mouseup="showValue = false" @mouseleave="showValue = false"
                                        @touchstart="showValue = true" @touchend="showValue = false"
                                        class="w-full h-1 appearance-none cursor-pointer bg-zinc-600 select-none
                                            [&::-webkit-slider-thumb]:appearance-none 
                                            [&::-webkit-slider-thumb]:h-4 
                                            [&::-webkit-slider-thumb]:w-2 
                                            [&::-webkit-slider-thumb]:bg-zinc-300 
                                            [&::-webkit-slider-thumb]:rounded-sm"
                                        :style="`background: linear-gradient(to right, #3b82f6 0%, #3b82f6 ${value}%, #52525b ${value}%, #52525b 100%)`"
                                    >
                                </div>
                            </div>

                            <!-- Dampers Controls Option -->
                            <div class="flex flex-col gap-1" draggable="false">

                                <p class="text-[0.7rem] text-black dark:text-white select-none">Dampers Control</p>

                                <div class="grid grid-cols-2 gap-2">

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none">AUTO</button>

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none">MANUAL</button>

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none">CLOSE (0%)</button>

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none">PURGE (100%)</button>
                                </div>
                                
                                <div x-data="{ value: 50, showValue: false }" class="flex flex-col items-center w-full max-w-xs p-2 relative" draggable="false">
                                    <div x-show="showValue" x-transition.opacity.duration.300ms class="bottom-4 px-2 py-1 bg-zinc-700 text-white text-xs font-sans rounded absolute">
                                        <span x-text="value + '%'" class="select-none"></span>
                                    </div>

                                    <input 
                                        type="range" 
                                        min="0" 
                                        max="100" 
                                        x-model="value"
                                        @mousedown="showValue = true" @mouseup="showValue = false" @mouseleave="showValue = false"
                                        @touchstart="showValue = true" @touchend="showValue = false"
                                        class="w-full h-1 appearance-none cursor-pointer bg-zinc-600 select-none
                                            [&::-webkit-slider-thumb]:appearance-none 
                                            [&::-webkit-slider-thumb]:h-4 
                                            [&::-webkit-slider-thumb]:w-2 
                                            [&::-webkit-slider-thumb]:bg-zinc-300 
                                            [&::-webkit-slider-thumb]:rounded-sm"
                                        :style="`background: linear-gradient(to right, #3b82f6 0%, #3b82f6 ${value}%, #52525b ${value}%, #52525b 100%)`"
                                    >
                                </div>
                            </div>

                            <!-- Safety Override Controls Option -->
                            <div class="flex flex-col gap-1" draggable="false">

                                <p class="text-[0.7rem] text-black dark:text-white select-none">Safety Override Control</p>

                                <div class="flex flex-col gap-2">

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none">AUTO</button>

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none">MANUAL</button>

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none">CLOSE (0%)</button>

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none">PURGE (100%)</button>
                                </div>
                            </div>

                            <!-- Building Mode Options -->
                            <div class="flex flex-col gap-1" draggable="false">

                                <p class="text-[0.7rem] text-black dark:text-white select-none">Building Mode</p>

                                <div class="grid grid-cols-2 gap-2">

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none"><p class="text-[0.5rem]">NORMAL</p><p class="text-[0.4rem]">(TARGET: 72 F)</p></button>

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none"><p class="text-[0.5rem]">SUMMER</p><p class="text-[0.4rem]">(TARGET: 68 F)</p></button>

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none"><p class="text-[0.5rem]">WINTER</p><p class="text-[0.4rem]">(TARGET: 82 F)</p></button>

                                    <button class="bg-[#C7C7C7] flex-1 py-0.75 rounded-lg text-[0.6rem] kanit-regular cursor-pointer select-none"><p class="text-[0.5rem]">ECONOMIZER</p></button>
                                </div>
                            </div>

                            <hr class="text-black dark:text-white mt-1 w-full flex-none">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

<script>
    if (localStorage.getItem('color-theme') === 'dark' || 
        (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }

    document.addEventListener('DOMContentLoaded', () => {
        const themeToggleBtn = document.getElementById('theme-toggle');

        themeToggleBtn.addEventListener('click', function() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('color-theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('color-theme', 'dark');
            }
        });
    });
</script>
</html>