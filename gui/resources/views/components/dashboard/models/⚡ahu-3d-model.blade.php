<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div>
    <div class="relative w-full h-[600px] bg-slate-950 rounded-2xl border border-slate-800" wire:ignore>
        <div id="ahu-canvas" class="w-full h-full"></div>

        <div class="absolute top-4 left-4 flex w-full gap-4">
            <!-- Fan Status -->
            <div class="p-2 bg-slate-900/80 backdrop-blur rounded-lg border border-slate-700">
                <p class="text-xs text-slate-500 uppercase font-bold">Fan Status</p>
                <p class="text-sm font-mono text-green-400" id="fan-speed-display">Fan Speed: 0.0%</p>
                <p class="text-sm font-mono text-green-400" id="supply-temp-display">Supply Temp: 0.0%</p>
                <!-- <p class="text-sm font-mono text-green-400" id="supply-temp-display">Supply Temp: 0.0%</p> -->
            </div>

            <!-- Return Air Temp -->
            <div class="p-2 bg-slate-900/80 backdrop-blur rounded-lg border border-slate-700">
                <p class="text-xs text-slate-500 uppercase font-bold">Return Air Temp</p>
                <p class="text-sm font-mono text-green-400" id="return-temp-display">Return Temp: 0.0%</p>
            </div>

            <!-- Dampers -->
            <div class="p-2 bg-slate-900/80 backdrop-blur rounded-lg border border-slate-700">
                <p class="text-xs text-slate-500 uppercase font-bold">Dampers</p>
                <p class="text-sm font-mono text-green-400" id="damper-position-display">Damper Pos: 0.0%</p>
                <p class="text-sm font-mono text-green-400" id="cfm-display">CFM: 0.0%</p>
            </div>

            <!-- Cooling and Heating Coils -->
            <div class="p-2 bg-slate-900/80 backdrop-blur rounded-lg border border-slate-700">
                <p class="text-xs text-slate-500 uppercase font-bold">Cooling and Heating Coils</p>
                <p class="text-sm font-mono text-green-400" id="cooling-coil-display">Cooling Coil: 0.0%</p>
                <p class="text-sm font-mono text-green-400" id="heating-coil-display">Heating Coil: 0.0%</p>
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
        const { GLTFLoader } = await import('three/addons/loaders/GLTFLoader.js');
        const { OrbitControls } = await import('three/addons/controls/OrbitControls.js');

        const canvas = document.getElementById('ahu-canvas');
        const width = canvas.offsetWidth || 800;
        const height = canvas.offsetHeight || 600;

        const renderer = new THREE.WebGLRenderer({ antialias: true });
        renderer.setSize(width, height);
        renderer.setPixelRatio(window.devicePixelRatio);
        renderer.setClearColor(0x020817, 1);
        canvas.appendChild(renderer.domElement);

        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(45, width / height, 0.1, 1000);

        const controls = new OrbitControls(camera, renderer.domElement);
        controls.enableDamping = true;

        scene.add(new THREE.AmbientLight(0xffffff, 1.5));
        const dirLight = new THREE.DirectionalLight(0xffffff, 2);
        dirLight.position.set(5, 10, 7);
        scene.add(dirLight);

        const loader = new GLTFLoader();
        loader.load(
            '{{ asset("models/AHU_3dmodel.glb") }}',
            (gltf) => {
                scene.add(gltf.scene);

                const box = new THREE.Box3().setFromObject(gltf.scene);
                const center = box.getCenter(new THREE.Vector3());
                const size = box.getSize(new THREE.Vector3());
                const maxDim = Math.max(size.x, size.y, size.z);

                const fov = camera.fov * (Math.PI / 180);
                const distance = (maxDim / 2) / Math.tan(fov / 2);

                camera.position.set(center.x, center.y, center.z + distance * 1.5);
                camera.near = distance / 100;
                camera.far = distance * 100;
                camera.updateProjectionMatrix();
                camera.lookAt(center);

                controls.target.copy(center);
                controls.minDistance = distance * 0.5;
                controls.maxDistance = distance * 3;
                controls.update();

                // Clear any existing lights and re-add with proper targeting
                scene.children.filter(c => c.isLight).forEach(c => scene.remove(c));

                scene.add(new THREE.AmbientLight(0xffffff, 2));

                const keyLight = new THREE.DirectionalLight(0xffffff, 2);
                keyLight.position.set(center.x + 5, center.y + 10, center.z + 7);
                keyLight.target.position.copy(center);
                scene.add(keyLight);
                scene.add(keyLight.target);

                const frontLight = new THREE.DirectionalLight(0xffffff, 3);
                frontLight.position.set(center.x, center.y, center.z + distance * 2);
                frontLight.target.position.copy(center);
                scene.add(frontLight);
                scene.add(frontLight.target);

                const backLight = new THREE.DirectionalLight(0xffffff, 3);
                backLight.position.set(center.x, center.y, center.z - distance * 2);
                backLight.target.position.copy(center);
                scene.add(backLight);
                scene.add(backLight.target);
            },
            undefined,
            (error) => console.error('GLB load error:', error)
        );

        window.addEventListener('resize', () => {
            const w = canvas.offsetWidth;
            const h = canvas.offsetHeight;
            renderer.setSize(w, h);
            camera.aspect = w / h;
            camera.updateProjectionMatrix();
        });

        function animate() {
            requestAnimationFrame(animate);
            controls.update();
            renderer.render(scene, camera);
        }
        animate();
    })();
</script>
@endscript