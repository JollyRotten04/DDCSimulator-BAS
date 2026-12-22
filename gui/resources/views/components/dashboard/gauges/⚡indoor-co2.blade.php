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
        <div id="indoor-co2-gauge" class="flex select-none justify-center w-14 h-11" wire:ignore></div>
        <canvas id="indoor-co2-overlay" class="absolute inset-0 pointer-events-none" width="56" height="44"></canvas>
    </div>

    <p class="text-black select-none dark:text-white text-[0.4rem] text-center uppercase">Indoor CO2</p>
</div>

@script
<script>
    let minCO2 = 400;
    let maxCO2 = 4000;
    let threshold = 1000;

    function calcPercentage(val) {
        return Math.min(100, Math.max(0, ((val - minCO2) / (maxCO2 - minCO2)) * 100));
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

        // Use the drawn track's position so the mark always sits on the bar
        const track = document.querySelector('#indoor-co2-gauge .apexcharts-radialbar-track path');
        if (!track) return;
        const trackBox = track.getBoundingClientRect();
        const canvasBox = canvas.getBoundingClientRect();
        const trackRadius = trackBox.width / 2;
        const radius = trackRadius + 3;
        const cx = trackBox.left - canvasBox.left + trackRadius;
        const cy = trackBox.top - canvasBox.top + trackRadius;

        [threshold].forEach(val => {
            const pct = (val - minCO2) / (maxCO2 - minCO2);
            const angleDeg = 180 - pct * 180;
            const angleRad = (angleDeg * Math.PI) / 180;

            const x1 = cx + radius * Math.cos(angleRad);
            const y1 = cy - radius * Math.sin(angleRad);
            const x2 = cx + (radius - 6) * Math.cos(angleRad);
            const y2 = cy - (radius - 6) * Math.sin(angleRad);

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
            height: 56,
            width: 56,
            type: 'radialBar',
            sparkline: { enabled: true },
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
                hollow: { margin: 0, size: '45%', background: 'transparent' },
                track: { background: '#ffffff', strokeWidth: '100%' },
                dataLabels: {
                    name: { show: false },
                    value: {
                        offsetY: 10,
                        fontSize: '9px',
                        fontWeight: 'bold',
                        color: '#f8fafc',
                        formatter: () => Math.round(currentCO2) + " ppm"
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