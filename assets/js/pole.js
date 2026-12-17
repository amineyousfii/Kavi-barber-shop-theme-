/* The barber pole beside "About us". It turns on its own and spins up as the page scrolls. */
import * as THREE from '../vendor/three.bundle.min.js';

const RED = '#a3182b';
const FOAM = '#f6f7f4';
const TILE = '#1d4a8c';

/** Diagonal stripes that repeat without a seam in both directions. */
function stripes() {
	const size = 1024;
	const canvas = document.createElement('canvas');
	canvas.width = canvas.height = size;
	const context = canvas.getContext('2d');
	const colours = [RED, FOAM, TILE, FOAM];
	for (let i = 0; i < 8; i++) {
		const left = (i / 4) * size;
		context.fillStyle = colours[i % 4];
		context.beginPath();
		context.moveTo(left, 0);
		context.lineTo(left + size / 4 + 1, 0);
		context.lineTo(left + size / 4 + 1 - size, size);
		context.lineTo(left - size, size);
		context.fill();
	}
	const texture = new THREE.CanvasTexture(canvas);
	texture.colorSpace = THREE.SRGBColorSpace;
	texture.wrapS = texture.wrapT = THREE.RepeatWrapping;
	texture.anisotropy = 8;
	return texture;
}

export default function pole(element, { motion }) {
	const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
	renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
	element.append(renderer.domElement);

	const scene = new THREE.Scene();
	const generator = new THREE.PMREMGenerator(renderer);
	scene.environment = generator.fromScene(new THREE.RoomEnvironment(), 0.03).texture;
	generator.dispose();
	const camera = new THREE.PerspectiveCamera(16, 1, 1, 200);
	const key = new THREE.DirectionalLight('#ffffff', 1.1);
	key.position.set(-4, 5, 8);
	scene.add(key);

	// Everything is built for a tube of radius 1. The tube is stretched to fit, the caps are not.
	const group = new THREE.Group();
	scene.add(group);

	const texture = stripes();
	const tube = new THREE.Mesh(
		new THREE.CylinderGeometry(0.9, 0.9, 1, 96, 1, true),
		new THREE.MeshStandardMaterial({ map: texture, roughness: 0.42, envMapIntensity: 0.7 })
	);
	const glass = new THREE.Mesh(
		new THREE.CylinderGeometry(1, 1, 1, 96, 1, true),
		new THREE.MeshPhysicalMaterial({ color: '#ffffff', transparent: true, opacity: 0.13, roughness: 0.04, clearcoat: 1, envMapIntensity: 2.2, depthWrite: false })
	);
	group.add(tube, glass);

	const chrome = new THREE.MeshStandardMaterial({ color: '#dfe5e8', metalness: 1, roughness: 0.13, envMapIntensity: 1.25 });
	const outline = [
		[0, 1.86], [0.24, 1.8], [0.38, 1.62], [0.36, 1.42], [0.2, 1.26], [0.17, 1.16],
		[0.34, 1.1], [0.72, 0.96], [1.0, 0.7], [1.13, 0.44], [1.15, 0.36],
		[1.26, 0.33], [1.28, 0.25], [1.28, 0.1], [1.24, 0.04], [1.12, 0.02],
		[1.12, -0.14], [1.2, -0.18], [1.2, -0.3], [1.02, -0.34], [0.9, -0.34],
	].map(([x, y]) => new THREE.Vector2(x, y));
	const capShape = new THREE.LatheGeometry(outline, 96);
	const top = new THREE.Mesh(capShape, chrome);
	const bottom = new THREE.Mesh(capShape, chrome);
	chrome.side = THREE.DoubleSide;
	bottom.rotation.x = Math.PI;
	group.add(top, bottom);

	const resize = () => {
		const { clientWidth: width, clientHeight: height } = renderer.domElement;
		if (!width || !height) return;
		renderer.setSize(width, height, false);
		camera.aspect = width / height;
		// One world unit is one tube radius, a fixed share of the space beside the text.
		const radius = Math.min(element.clientWidth * 0.27, height * 0.085);
		const visible = height / radius;
		camera.position.z = visible / 2 / Math.tan((camera.fov / 2) * (Math.PI / 180));
		camera.far = camera.position.z + 40;
		camera.updateProjectionMatrix();
		const length = Math.max(4, element.clientHeight / radius - 4.2);
		tube.scale.y = glass.scale.y = length;
		top.position.y = length / 2;
		bottom.position.y = -length / 2;
		texture.repeat.set(1, length / (2 * Math.PI * 0.9));
	};

	let speed = 0.6;
	let angle = 0;
	let lean = 0;
	let turn = 0;
	const aim = { x: 0, y: 0 };
	const draw = (delta) => {
		angle += speed * delta;
		tube.rotation.y = angle;
		top.rotation.y = angle * 0.2;
		lean += (aim.x * 0.09 - lean) * 0.06;
		turn += (aim.y * 0.07 - turn) * 0.06;
		group.rotation.z = -0.055 - lean;
		group.rotation.x = 0.05 + turn;
		renderer.render(scene, camera);
	};

	resize();
	new ResizeObserver(() => {
		resize();
		if (!motion) draw(0);
	}).observe(element);

	if (!motion) {
		draw(0);
		element.classList.add('is-ready');
		return;
	}

	const { gsap, ScrollTrigger } = window;
	const tick = (time, delta) => {
		// getVelocity is in pixels per second.
		const target = 0.6 + gsap.utils.clamp(-9, 9, ScrollTrigger.getAll().length ? velocity() * 0.0045 : 0);
		speed += (target - speed) * 0.07;
		draw(Math.min(delta, 50) / 1000);
	};
	let lastY = window.scrollY;
	let lastTime = performance.now();
	const velocity = () => {
		const now = performance.now();
		const value = ((window.scrollY - lastY) / Math.max(now - lastTime, 8)) * 1000;
		lastY = window.scrollY;
		lastTime = now;
		return value;
	};
	addEventListener('pointermove', (event) => {
		aim.x = (event.clientX / innerWidth) * 2 - 1;
		aim.y = (event.clientY / innerHeight) * 2 - 1;
	}, { passive: true });

	new IntersectionObserver(([entry]) => {
		gsap.ticker.remove(tick);
		if (entry.isIntersecting) gsap.ticker.add(tick);
	}, { rootMargin: '120px' }).observe(element);
	draw(0);
	element.classList.add('is-ready');
}
