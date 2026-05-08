<?php

use Livewire\Component;
use Livewire\Attributes\On;

new class extends Component
{
    public float $outdoorTemperature = 0;

    public function mount($value)
    {
        $this->outdoorTemperature = $value;
    }

    #[On('update-outdoor-temperature')]
    public function updateOutdoorTemperature($value) {
        $this->outdoorTemperature = $value;
    }
};
?>

<div class="flex flex-col items-center gap-2">
    <div class="overflow-hidden shadow-2xl border-2 rounded-md bg-[#2f3032] border-stone-400 relative">
        <div id="outdoor-temperature-gauge" class="flex select-none justify-center rounded-full w-14 h-8" wire:ignore></div>
        <canvas id="outdoor-temperature-overlay" class="absolute inset-0 pointer-events-none" width="56" height="32"></canvas>
    </div>

    <p class="text-black select-none dark:text-white text-[0.4rem] uppercase">Outdoor Temperature</p>
</div>

@script
<script>
    let minTemp = 60;
    let maxTemp = 90;
    let threshold = minTemp + (maxTemp - minTemp) * 0.75;

    function calcPercentage(val) {
        return ((val - minTemp) / (maxTemp - minTemp)) * 100;
    }

    function getColor(val) {
        return val >= threshold ? '#ef4444' : '#00c951';
    }

    function drawTicks() {
        const canvas = document.getElementById('outdoor-temperature-overlay');
        const ctx = canvas.getContext('2d');
        const w = canvas.width;
        const h = canvas.height;

        ctx.clearRect(0, 0, w, h);

        const cx = w / 2;
        const cy = h;
        const radius = w * 0.38;

        [threshold].forEach(val => {
            const pct = (val - minTemp) / (maxTemp - minTemp);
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

    let currentTemp = {{ $outdoorTemperature }};

    var options = {
        series: [calcPercentage(currentTemp)],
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
                        formatter: () => currentTemp + "°F"
                    }
                }
            }
        },
        fill: { type: 'solid', colors: [getColor(currentTemp)] },
        stroke: { lineCap: 'round' }
    };

    var chart = new ApexCharts(document.querySelector("#outdoor-temperature-gauge"), options);
    chart.render().then(() => drawTicks());

    $wire.$watch('outdoorTemperature', val => {
        currentTemp = val;
        chart.updateOptions({ fill: { colors: [getColor(val)] } });
        chart.updateSeries([calcPercentage(val)]);
    });
</script>
@endscript