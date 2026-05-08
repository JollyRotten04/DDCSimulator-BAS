<?php

use Livewire\Component;
use Livewire\Attributes\On;

new class extends Component
{
    public float $fanSpeed = 0.0;
    public float $supplyTemp = 0.0;
    public float $returnTemp = 0.0;
    public float $damperPos = 0.0;
    public float $cfm = 0.0;
    public float $cooling = 0.0;
    public float $heating = 0.0;

    #[On('ahu-model-data-update')]
    public function handleAhuDataUpdated(float $supplyFanSpeed, float $outdoorDampersPosition, float $coolingValvePosition)
    {
        // Log::info("Received AHU data update: Fan Speed = $supplyFanSpeed, Damper Position = $outdoorDampersPosition, Cooling Valve Position = $coolingValvePosition");
        $this->fanSpeed  = $supplyFanSpeed;
        $this->damperPos = $outdoorDampersPosition;
        $this->cooling   = $coolingValvePosition;
    }
};
?>

<div wire:poll.1s>
    <div class="relative w-full h-[600px] bg-slate-950 rounded-2xl border border-slate-800">
        <div id="ahu-canvas" class="w-full h-full" wire:ignore></div>

        <div class="absolute top-4 left-4 flex w-full gap-4 pointer-events-none">
            <div class="p-2 bg-slate-900/80 backdrop-blur rounded-lg border border-slate-700">
                <p class="text-xs text-slate-500 uppercase font-bold">Fan Status</p>
                <p class="text-sm font-mono text-green-400" id="fan-speed-display">Fan Speed: {{ $fanSpeed }}%</p>
                <p class="text-sm font-mono text-green-400" id="supply-temp-display">Supply Temp: 0.0 °F</p>
            </div>

            <div class="p-2 bg-slate-900/80 backdrop-blur rounded-lg border border-slate-700">
                <p class="text-xs text-slate-500 uppercase font-bold">Return Air</p>
                <p class="text-sm font-mono text-green-400" id="return-temp-display">Return Temp: 0.0 °F</p>
            </div>

            <div class="p-2 bg-slate-900/80 backdrop-blur rounded-lg border border-slate-700">
                <p class="text-xs text-slate-500 uppercase font-bold">Dampers</p>
                <p class="text-sm font-mono text-green-400" id="damper-position-display">Damper Pos: {{ $damperPos }}%</p>
                <p class="text-sm font-mono text-green-400" id="cfm-display">CFM: 0</p>
            </div>

            <div class="p-2 bg-slate-900/80 backdrop-blur rounded-lg border border-slate-700">
                <p class="text-xs text-slate-500 uppercase font-bold">Coils</p>
                <p class="text-sm font-mono text-blue-400" id="cooling-coil-display">Cooling: {{ $cooling }}%</p>
                <p class="text-sm font-mono text-red-400" id="heating-coil-display">Heating: 0.0%</p>
            </div>
        </div>
    </div>
</div>

@assets
<script type="importmap">
{
    "imports": {
        "three": "https://cdn.jsdelivr.net/npm/three@0.170.0/build/three.module.js",
        "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.170.0/examples/jsm/"
    }
}
</script>
@endassets

@script
<script>
    (async () => {
        const THREE = await import('three');
        const { GLTFLoader }    = await import('three/addons/loaders/GLTFLoader.js');
        const { OrbitControls } = await import('three/addons/controls/OrbitControls.js');

        const canvas = document.getElementById('ahu-canvas');
        const width  = canvas.offsetWidth  || 800;
        const height = canvas.offsetHeight || 600;

        let fanBlades      = null;
        let currentFanSpeed = 0;

        // ── Renderer ──────────────────────────────────────────────────────────
        const renderer = new THREE.WebGLRenderer({ antialias: true });
        renderer.setSize(width, height);
        renderer.setPixelRatio(window.devicePixelRatio);
        renderer.setClearColor(0x020817, 1);
        canvas.appendChild(renderer.domElement);

        // ── Scene / Camera / Controls ─────────────────────────────────────────
        const scene    = new THREE.Scene();
        const camera   = new THREE.PerspectiveCamera(45, width / height, 0.1, 1000);
        const controls = new OrbitControls(camera, renderer.domElement);
        controls.enableDamping = true;

        // ── Load model ────────────────────────────────────────────────────────
        const loader = new GLTFLoader();
        loader.load(
            '{{ asset("models/AHU_3dmodel.glb") }}',
            (gltf) => {
                const model = gltf.scene;
                scene.add(model);

                fanBlades = model.getObjectByName('FanBlades');
                if (!fanBlades) console.warn('FanBlades object not found in GLB!');

                const box    = new THREE.Box3().setFromObject(model);
                const center = box.getCenter(new THREE.Vector3());
                const size   = box.getSize(new THREE.Vector3());
                const maxDim = Math.max(size.x, size.y, size.z);
                const fov    = camera.fov * (Math.PI / 180);
                const dist   = (maxDim / 2) / Math.tan(fov / 2);

                camera.position.set(center.x, center.y, center.z - dist * 0.9);
                camera.updateProjectionMatrix();
                camera.lookAt(center);

                controls.target.copy(center);
                controls.minDistance = dist * 0.5;
                controls.maxDistance = dist * 2.5;
                controls.update();

                // Lighting
                scene.add(new THREE.HemisphereLight(0xffffff, 0x444444, 1.5));

                const keyLight = new THREE.DirectionalLight(0xffffff, 2.5);
                keyLight.position.set(center.x + 5, center.y + 10, center.z + 7);
                keyLight.target.position.copy(center);
                scene.add(keyLight);
                scene.add(keyLight.target);

                const backLight = new THREE.DirectionalLight(0xffffff, 2.0);
                backLight.position.set(center.x - 5, center.y + 5, center.z - 10);
                backLight.target.position.copy(center);
                scene.add(backLight);
                scene.add(backLight.target);
            },
            undefined,
            (error) => console.error('GLB load error:', error)
        );

        // ── Livewire event listener ───────────────────────────────────────────
        // The grandparent dispatches positional args:
        //   dispatch('ahu-model-data-update', $supplyFanSpeed, $outdoorDampersPosition, $coolingValvePosition)
        //
        // Livewire 3 sends these as an ordered array, so data[0], data[1], data[2].
        window.addEventListener('ahu-model-data-update', (event) => {
            const supplyFanSpeed         = event.detail[0] ?? 0;
            const outdoorDampersPosition = event.detail[1] ?? 0;
            const coolingValvePosition   = event.detail[2] ?? 0;

            // console.log(`Received AHU data update: Fan Speed = ${supplyFanSpeed}%, Damper Position = ${outdoorDampersPosition}%, Cooling Valve Position = ${coolingValvePosition}%`);

            currentFanSpeed = supplyFanSpeed;
            console.log(currentFanSpeed);

            document.getElementById('fan-speed-display').innerText       = `Fan Speed: ${supplyFanSpeed.toFixed(1)}%`;
            document.getElementById('damper-position-display').innerText = `Damper Pos: ${outdoorDampersPosition.toFixed(1)}%`;
            document.getElementById('cooling-coil-display').innerText    = `Cooling: ${coolingValvePosition.toFixed(1)}%`;
        });

        // ── Resize handler ────────────────────────────────────────────────────
        window.addEventListener('resize', () => {
            const w = canvas.offsetWidth;
            const h = canvas.offsetHeight;
            renderer.setSize(w, h);
            camera.aspect = w / h;
            camera.updateProjectionMatrix();
        });

        // ── Render loop ───────────────────────────────────────────────────────
        function animate() {
            requestAnimationFrame(animate);
            if (fanBlades && currentFanSpeed > 0) {
                fanBlades.rotation.y += (currentFanSpeed / 100) * 0.2;
            }
            controls.update();
            renderer.render(scene, camera);
        }
        animate();
    })();
</script>
@endscript