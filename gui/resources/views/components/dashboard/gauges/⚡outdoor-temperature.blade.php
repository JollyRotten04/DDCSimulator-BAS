<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="flex flex-col items-center gap-2">
    <div class="overflow-hidden shadow-2xl border-2 rounded-md bg-[#2f3032] border-stone-400">

        <div id="outdoor-temperature-gauge" class="flex select-none justify-center rounded-full w-14 h-8" wire:ignore></div>
    </div>

    <p class="text-black select-none dark:text-white text-[0.4rem] uppercase">Outdoor Temperature</p>
                
                <!-- <div class="flex justify-between text-xs text-slate-500 mt-2 px-4">
                    <span>60°F</span>
                    <span>90°F</span>
                </div> -->
</div>

@script
<script>
    // The actual temperature from your DDC simulator
    let currentTemp = 73.1;
    
    // The scale of the gauge
    let minTemp = 60;
    let maxTemp = 90;
    
    // Calculate the percentage for the radial bar (0-100%)
    let gaugePercentage = ((currentTemp - minTemp) / (maxTemp - minTemp)) * 100;

    var options = {
        series: [gaugePercentage], // Feed it the calculated percentage!
        chart: {
            height: 72, // matches w-48 (48 * 4 = 192px)
            width: 256,
            type: 'radialBar',
            animations: {
                enabled: true,
                easing: 'easeinout',
                speed: 800 
            }
        },
        plotOptions: {
            radialBar: {
                startAngle: -90,
                endAngle: 90,
                hollow: {
                    margin: 15,
                    size: '30%',
                    background: 'transparent',
                },
                track: {
                    background: '#ffffff',  
                    strokeWidth: '100%',
                },
                dataLabels: {
                    name: {
                        show: false,
                    },
                    value: {
                        fontSize: '10px',
                        fontWeight: 'bold',
                        color: '#f8fafc', 
                        // Override the formatter to show the ACTUAL temp, not the percentage
                        formatter: function (val) {
                            return currentTemp + "°F";
                        }
                    }
                }
            }
        },
        fill: {
            type: 'solid',
            colors: ['#22c55e'] 
        },
        stroke: {
            lineCap: 'round'
        }
    };

    var chart = new ApexCharts(document.querySelector("#outdoor-temperature-gauge"), options);
    chart.render();
</script>
@endscript