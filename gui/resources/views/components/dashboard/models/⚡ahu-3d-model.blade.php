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

<div wire:poll.1s class="h-full">
    <div class="relative w-full h-full overflow-hidden bg-slate-950 rounded-2xl border border-slate-800">
        <div id="ahu-canvas" class="absolute inset-0" wire:ignore></div>

        <div id="ahu-status-cards" class="absolute top-4 inset-x-4 flex gap-4 pointer-events-none">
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

        // Radians per second at 100%. Kept slow because the blades are only about 4.5° apart:
        // much faster and they appear to flicker or turn backwards.
        const FULL_SPEED_ROTATION = 2;

        let fanWheel       = null;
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

        // ── Fit the model to the panel ────────────────────────────────────────
        const statusCards = document.getElementById('ahu-status-cards');
        let modelSize   = null;
        let fitDistance = 0;

        // Sizes the view to its panel and centres the model in the space below the status cards
        function fitView() {
            const w = canvas.clientWidth;
            const h = canvas.clientHeight;
            if (!w || !h) return;

            const covered = Math.min(statusCards.offsetTop + statusCards.offsetHeight, h * 0.5);
            renderer.setSize(w, h);
            camera.aspect = w / h;
            camera.setViewOffset(w, h, 0, -covered / 2, w, h);

            if (modelSize) {
                const halfView = Math.tan(THREE.MathUtils.degToRad(camera.fov) / 2);
                const forWidth  = modelSize.x / 2 / (halfView * camera.aspect);
                const forHeight = modelSize.y / 2 / (halfView * (h - covered) / h);
                const distance  = Math.max(forWidth, forHeight) * 1.1 + modelSize.z / 2;

                // Scale the current distance so a rotated or zoomed view is kept
                const offset = camera.position.clone().sub(controls.target);
                camera.position.copy(controls.target).add(offset.multiplyScalar(distance / fitDistance));
                fitDistance = distance;
                controls.minDistance = distance * 0.5;
                controls.maxDistance = distance * 2.5;
                controls.update();
            }

            renderer.render(scene, camera);
        }

        // ── Fan wheel ─────────────────────────────────────────────────────────
        // The model has no single fan object. Its blades are separate parts named Cube.095 to
        // Cube.172 plus Cube.026 (the loader drops the dot), set around the drum Cylinder.064.
        // Update these names if the model is exported again with different ones.
        function createFanWheel(model) {
            const drum   = model.getObjectByName('Cylinder064');
            const blades = model.children.filter(({ name }) => {
                const number = Number(name.match(/^Cube(\d{3})$/)?.[1]);
                return number === 26 || (number >= 95 && number <= 172);
            });
            if (!drum || !blades.length) return null;

            const wheel = new THREE.Group();
            wheel.position.copy(drum.position);
            model.add(wheel);
            blades.forEach(blade => wheel.attach(blade));
            return wheel;
        }

        // ── Load model ────────────────────────────────────────────────────────
        const loader = new GLTFLoader();
        loader.load(
            '{{ asset("models/AHU_3dmodel.glb") }}',
            (gltf) => {
                const model = gltf.scene;
                scene.add(model);

                fanWheel = createFanWheel(model);
                if (!fanWheel) console.warn('Fan blades not found in the 3D model, so the fan will not spin.');

                const box    = new THREE.Box3().setFromObject(model);
                const center = box.getCenter(new THREE.Vector3());
                const size   = box.getSize(new THREE.Vector3());

                // Start one unit in front of the model; fitView() sets the real distance
                controls.target.copy(center);
                camera.position.set(center.x, center.y, center.z - 1);
                modelSize   = size;
                fitDistance = 1;
                fitView();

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

            document.getElementById('fan-speed-display').innerText       = `Fan Speed: ${supplyFanSpeed.toFixed(1)}%`;
            document.getElementById('damper-position-display').innerText = `Damper Pos: ${outdoorDampersPosition.toFixed(1)}%`;
            document.getElementById('cooling-coil-display').innerText    = `Cooling: ${coolingValvePosition.toFixed(1)}%`;
        });

        // ── Resize handler ────────────────────────────────────────────────────
        // Watches the panel and cards, so layout changes count as well as window resizes
        const resizeObserver = new ResizeObserver(fitView);
        resizeObserver.observe(canvas);
        resizeObserver.observe(statusCards);

        // ── Render loop ───────────────────────────────────────────────────────
        const clock = new THREE.Clock();
        function animate() {
            requestAnimationFrame(animate);
            const seconds = Math.min(clock.getDelta(), 0.1); // no jump after the tab was in the background
            if (fanWheel && currentFanSpeed > 0) {
                // Clockwise from the front, so the top of the wheel moves towards the outlet
                fanWheel.rotation.z += (currentFanSpeed / 100) * FULL_SPEED_ROTATION * seconds;
            }
            controls.update();
            renderer.render(scene, camera);
        }
        animate();
    })();
</script>
@endscript