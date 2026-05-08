<?php

use Livewire\Component;
use Livewire\Attributes\On;

new class extends Component
{
    public float $indoorCO2 = 0;

    public function mount($value)
    {
        $this->indoorCO2 = $value;
    }

    #[On('update-indoor-co2')]
    public function updateCO2($value)
    {
        $this->indoorCO2 = $value;
    }
};
?>

<div class="flex flex-col items-center gap-2">
    <div class="overflow-hidden shadow-2xl border-2 rounded-md bg-[#2f3032] border-stone-400 relative">
        <div id="indoor-co2-gauge" class="flex select-none justify-center rounded-full w-14 h-8" wire:ignore></div>
        <canvas id="indoor-co2-overlay" class="absolute inset-0 pointer-events-none" width="56" height="32"></canvas>
    </div>

    <p class="text-black select-none dark:text-white text-[0.4rem] uppercase">Indoor CO2</p>
</div>

@script
<script>
    let minCO2 = 400;
    let maxCO2 = 4000;
    let threshold = 1000;

    function calcPercentage(val) {
        return ((val - minCO2) / (maxCO2 - minCO2)) * 100;
    }

    function getColor(val) {
        return val >= threshold ? '#ef4444' : '#00c951';
    }

    function drawTicks() {
        const canvas = document.getElementById('indoor-co2-overlay');
        const ctx = canvas.getContext('2d');
        const w = canvas.width;
        const h = canvas.height;

        ctx.clearRect(0, 0, w, h);

        const cx = w / 2;
        const cy = h;
        const radius = w * 0.38;

        [threshold].forEach(val => {
            const pct = (val - minCO2) / (maxCO2 - minCO2);
            const angleDeg = 180 - pct * 180;
            const angleRad = (angleDeg * Math.PI) / 180;

            const x1 = cx + radius * Math.cos(angleRad);
            const y1 = cy - radius * Math.sin(angleRad);
            const x2 = cx + (radius - 5) * Math.cos(angleRad);
            const y2 = cy - (radius - 5) * Math.sin(angleRad);

            ctx.beginPath();
            ctx.moveTo(x1, y1);
            ctx.lineTo(x2, y2);
            ctx.strokeStyle = '#facc15';
            ctx.lineWidth = 1.5;
            ctx.stroke();
        });
    }

    let currentCO2 = {{ $indoorCO2 }};

    var options = {
        series: [calcPercentage(currentCO2)],
        chart: {
            height: 72,
            width: 256,
            type: 'radialBar',
            animations: { enabled: true, easing: 'easeinout', speed: 800 },
            events: {
                rendered: () => drawTicks(),
                updated: () => drawTicks(),
            }
        },
        plotOptions: {
            radialBar: {
                startAngle: -90,
                endAngle: 90,
                hollow: { margin: 15, size: '30%', background: 'transparent' },
                track: { background: '#ffffff', strokeWidth: '100%' },
                dataLabels: {
                    name: { show: false },
                    value: {
                        fontSize: '10px',
                        fontWeight: 'bold',
                        color: '#f8fafc',
                        formatter: () => currentCO2 + " ppm"
                    }
                }
            }
        },
        fill: { type: 'solid', colors: [getColor(currentCO2)] },
        stroke: { lineCap: 'round' }
    };

    var chart = new ApexCharts(document.querySelector("#indoor-co2-gauge"), options);
    chart.render().then(() => drawTicks());

    $wire.$watch('indoorCO2', val => {
        currentCO2 = val;
        chart.updateOptions({ fill: { colors: [getColor(val)] } });
        chart.updateSeries([calcPercentage(val)]);
    });
</script>
@endscript