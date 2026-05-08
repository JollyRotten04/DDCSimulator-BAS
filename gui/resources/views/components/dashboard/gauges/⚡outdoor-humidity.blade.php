<?php

use Livewire\Component;
use Livewire\Attributes\On;

new class extends Component
{
    public float $outdoorHumidity = 0;

    public function mount($value)
    {
        $this->outdoorHumidity = $value;
    }

    #[On('update-outdoor-humidity')]
    public function updateHumidity($value) {
        $this->outdoorHumidity = $value;
    }
};
?>

<div class="flex flex-col items-center gap-2">
    <div class="overflow-hidden shadow-2xl border-2 rounded-md bg-[#2f3032] border-stone-400 relative">
        <div id="outdoor-humidity-gauge" class="flex select-none justify-center rounded-full w-14 h-8" wire:ignore></div>
        <canvas id="outdoor-humidity-overlay" class="absolute inset-0 pointer-events-none" width="56" height="32"></canvas>
    </div>

    <p class="text-black select-none dark:text-white text-[0.4rem] uppercase">Outdoor Humidity</p>
</div>

@script
<script>
    let minHumidity = 0;
    let maxHumidity = 100;
    let threshold = 60;

    function calcPercentage(val) {
        return ((val - minHumidity) / (maxHumidity - minHumidity)) * 100;
    }

    function getColor(val) {
        return val >= threshold ? '#ef4444' : '#00c951';
    }

    function drawTicks() {
        const canvas = document.getElementById('outdoor-humidity-overlay');
        const ctx = canvas.getContext('2d');
        const w = canvas.width;
        const h = canvas.height;

        ctx.clearRect(0, 0, w, h);

        const cx = w / 2;
        const cy = h;
        const radius = w * 0.38;

        [threshold].forEach(val => {
            const pct = (val - minHumidity) / (maxHumidity - minHumidity);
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

    let currentHumidity = {{ $outdoorHumidity }};

    var options = {
        series: [calcPercentage(currentHumidity)],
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
                        formatter: () => currentHumidity + "% RH"
                    }
                }
            }
        },
        fill: { type: 'solid', colors: [getColor(currentHumidity)] },
        stroke: { lineCap: 'round' }
    };

    var chart = new ApexCharts(document.querySelector("#outdoor-humidity-gauge"), options);
    chart.render().then(() => drawTicks());

    $wire.$watch('outdoorHumidity', val => {
        currentHumidity = val;
        chart.updateOptions({ fill: { colors: [getColor(val)] } });
        chart.updateSeries([calcPercentage(val)]);
    });
</script>
@endscript