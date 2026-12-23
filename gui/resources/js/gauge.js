/**
 * Alpine component behind <x-dashboard.gauge>: a half-circle gauge with a mark at its warning limit.
 * The bar turns red once the reading reaches the limit.
 */
export default ({ min, max, limit, decimals, unit }) => {
    // Kept outside the returned object so Alpine does not wrap the chart in a proxy
    let chart = null;
    let current = null;

    const percentage = (value) => Math.min(100, Math.max(0, ((value - min) / (max - min)) * 100));
    const color = (value) => (value >= limit ? '#ef4444' : '#00c951');

    return {
        // Runs whenever the reading changes
        show(value) {
            if (value === current) return;
            const isFirst = current === null;
            current = value;

            if (isFirst) {
                this.draw();
                return;
            }

            chart.updateOptions({ fill: { colors: [color(value)] } });
            chart.updateSeries([percentage(value)]);
        },

        draw() {
            const drawLimit = () => this.drawLimit();

            chart = new ApexCharts(this.$refs.chart, {
                series: [percentage(current)],
                chart: {
                    height: 56,
                    width: 56,
                    type: 'radialBar',
                    sparkline: { enabled: true },
                    animations: { enabled: true, easing: 'easeinout', speed: 800 },
                    events: { rendered: drawLimit, updated: drawLimit },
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
                                formatter: () => current.toFixed(decimals) + unit,
                            },
                        },
                    },
                },
                fill: { type: 'solid', colors: [color(current)] },
                stroke: { lineCap: 'round' },
            });
            chart.render().then(drawLimit);
        },

        drawLimit() {
            const canvas = this.$refs.overlay;
            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);

            // Use the drawn track's position so the mark always sits on the bar
            const track = this.$refs.chart.querySelector('.apexcharts-radialbar-track path');
            if (!track) return;
            const trackBox = track.getBoundingClientRect();
            const canvasBox = canvas.getBoundingClientRect();
            const trackRadius = trackBox.width / 2;
            const cx = trackBox.left - canvasBox.left + trackRadius;
            const cy = trackBox.top - canvasBox.top + trackRadius;

            const angle = Math.PI * (1 - (limit - min) / (max - min));
            const outer = trackRadius + 3;
            const inner = outer - 6;

            ctx.beginPath();
            ctx.moveTo(cx + outer * Math.cos(angle), cy - outer * Math.sin(angle));
            ctx.lineTo(cx + inner * Math.cos(angle), cy - inner * Math.sin(angle));
            ctx.strokeStyle = '#facc15';
            ctx.lineWidth = 1.5;
            ctx.stroke();
        },

        destroy() {
            chart?.destroy();
        },
    };
};
