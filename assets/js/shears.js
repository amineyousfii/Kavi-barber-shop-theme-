/* Brass scissors over a burgundy comb, beside "About us".
 * They sway on their own, snip as the page scrolls, and turn when dragged.
 */
import * as THREE from '../vendor/three.bundle.min.js?v=2'; // Raise v when the bundle changes.

const BRASS = '#c59b27';
const BURGUNDY = '#510b1a';

const curve = (points) => new THREE.CatmullRomCurve3(points.map(([x, y, z = 0]) => new THREE.Vector3(x, y, z)));

/** One half of the scissors, blade up, finger ring down on the left. The other half is its mirror image. */
function half(metal, polished, withRest) {
	const part = new THREE.Group();

	const outline = new THREE.Shape();
	outline.moveTo(-0.2, -0.75);
	outline.quadraticCurveTo(0.36, -0.7, 0.42, 0);
	outline.quadraticCurveTo(0.46, 1.2, 0.36, 2.7);
	outline.quadraticCurveTo(0.27, 4.2, 0, 5.3);
	outline.quadraticCurveTo(-0.1, 4.4, -0.12, 2.6);
	outline.quadraticCurveTo(-0.16, 1, -0.4, 0.15);
	outline.quadraticCurveTo(-0.48, -0.5, -0.2, -0.75);
	const blade = new THREE.Mesh(
		new THREE.ExtrudeGeometry(outline, { depth: 0.05, bevelEnabled: true, bevelThickness: 0.06, bevelSize: 0.08, bevelOffset: -0.08, bevelSegments: 3, curveSegments: 28 }),
		polished
	);
	blade.position.z = 0.02;

	const shank = new THREE.Mesh(
		new THREE.TubeGeometry(curve([[0, -0.35, 0.07], [-0.14, -1.2, 0.07], [-0.34, -2.3, 0.04], [-0.52, -3.2, 0], [-0.62, -3.75, 0]]), 48, 0.17, 20),
		metal
	);
	const ring = new THREE.Mesh(new THREE.TorusGeometry(0.72, 0.15, 24, 72), metal);
	ring.position.set(-0.98, -4.4, 0);
	ring.rotation.z = -0.3;
	ring.scale.set(0.92, 1.14, 1);
	part.add(blade, shank, ring);

	if (withRest) {
		const rest = new THREE.Mesh(new THREE.TubeGeometry(curve([[-1.3, -5.12], [-1.58, -5.6], [-2.02, -5.88], [-2.45, -5.8]]), 32, 0.1, 16), metal);
		const tip = new THREE.Mesh(new THREE.SphereGeometry(0.135, 24, 16), metal);
		tip.position.set(-2.45, -5.8, 0);
		part.add(rest, tip);
	}
	return part;
}

/** A barber's comb: coarse teeth on one half, fine teeth on the other. */
function comb() {
	const LENGTH = 10.4;
	const shape = new THREE.Shape();
	shape.moveTo(0, -LENGTH / 2 + 0.2);
	shape.quadraticCurveTo(0, -LENGTH / 2, 0.22, -LENGTH / 2);
	shape.lineTo(1.5, -LENGTH / 2 + 0.06);
	let y = -LENGTH / 2 + 0.4;
	shape.lineTo(1.5, y);
	while (y < LENGTH / 2 - 0.5) {
		const pitch = y < 0 ? 0.26 : 0.17;
		const gap = pitch * 0.46;
		shape.lineTo(0.62, y + gap * 0.2);
		shape.lineTo(0.62, y + gap * 0.8);
		shape.lineTo(1.44, y + gap);
		shape.lineTo(1.5, y + gap + (pitch - gap) / 2);
		shape.lineTo(1.44, y + pitch);
		y += pitch;
	}
	shape.lineTo(1.5, LENGTH / 2 - 0.06);
	shape.lineTo(0.22, LENGTH / 2);
	shape.quadraticCurveTo(0, LENGTH / 2, 0, LENGTH / 2 - 0.2);
	const geometry = new THREE.ExtrudeGeometry(shape, { depth: 0.12, bevelEnabled: true, bevelThickness: 0.03, bevelSize: 0.02, bevelOffset: -0.02, bevelSegments: 2, curveSegments: 12 });
	geometry.translate(-0.7, 0, -0.06);
	return new THREE.Mesh(geometry, new THREE.MeshPhysicalMaterial({ color: '#43040f', roughness: 0.34, clearcoat: 0.7, clearcoatRoughness: 0.18, envMapIntensity: 0.5 }));
}

export default function shears(element, { motion }) {
	const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
	renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
	element.append(renderer.domElement);

	const scene = new THREE.Scene();
	const generator = new THREE.PMREMGenerator(renderer);
	scene.environment = generator.fromScene(new THREE.RoomEnvironment(), 0.025).texture;
	generator.dispose();
	const camera = new THREE.PerspectiveCamera(24, 1, 1, 120);
	const key = new THREE.DirectionalLight('#fff3dc', 2.2);
	key.position.set(-5, 7, 9);
	scene.add(key);

	const metal = new THREE.MeshStandardMaterial({ color: BRASS, metalness: 1, roughness: 0.24, envMapIntensity: 1.6 });
	// The flat blades need a softer finish, or they mirror the dark half of the room.
	const polished = new THREE.MeshStandardMaterial({ color: '#dcb650', metalness: 0.78, roughness: 0.4, envMapIntensity: 1.7 });
	const right = half(metal, polished, true);
	// Mirror the second half by turning it over, so its surfaces keep facing outwards.
	const left = half(metal, polished, false);
	left.rotation.y = Math.PI;
	const halves = [new THREE.Group(), new THREE.Group()];
	halves[0].add(right);
	halves[1].add(left);

	const screw = new THREE.Mesh(new THREE.CylinderGeometry(0.25, 0.27, 0.42, 48), metal);
	screw.rotation.x = Math.PI / 2;
	const slot = new THREE.Mesh(new THREE.CylinderGeometry(0.13, 0.13, 0.46, 32), new THREE.MeshStandardMaterial({ color: BURGUNDY, roughness: 0.35 }));
	slot.rotation.x = Math.PI / 2;
	const scissors = new THREE.Group();
	scissors.add(...halves, screw, slot);
	scissors.position.set(0.1, 0.35, 0.75);

	const back = comb();
	back.position.set(0.1, 0, -0.75);
	back.rotation.z = -0.52;

	const body = new THREE.Group();
	body.add(scissors, back);
	const lean = new THREE.Group();
	lean.add(body);
	scene.add(lean);

	const resize = () => {
		const { clientWidth: width, clientHeight: height } = renderer.domElement;
		if (!width || !height) return;
		renderer.setSize(width, height, false);
		camera.aspect = width / height;
		// The pair is about 12 high and 8.6 wide. On a wide, low space it lies on its side.
		const lying = element.clientWidth > element.clientHeight * 1.05;
		lean.rotation.z = lying ? -1.25 : 0.16;
		const size = lying ? { x: 13.4, y: 9.2 } : { x: 8.6, y: 12.2 };
		const view = Math.max(size.y * (height / element.clientHeight), (size.x * (width / element.clientWidth)) / camera.aspect);
		camera.position.z = view / 2 / Math.tan((camera.fov / 2) * (Math.PI / 180));
		camera.updateProjectionMatrix();
	};

	const pose = { open: 0.16, turn: -0.42, tip: 0.1 };
	const draw = () => {
		halves[0].rotation.z = -pose.open;
		halves[1].rotation.z = pose.open;
		body.rotation.y = pose.turn;
		body.rotation.x = pose.tip;
		renderer.render(scene, camera);
	};

	resize();
	new ResizeObserver(() => {
		resize();
		draw();
	}).observe(element);
	draw();
	element.classList.add('is-ready');

	/* Drag to turn. Works with or without automatic motion. */

	let held = false;
	let push = 0;
	let spun = 0;
	let lastX = 0;
	element.addEventListener('pointerdown', (event) => {
		held = true;
		push = 0;
		lastX = event.clientX;
		element.setPointerCapture(event.pointerId);
	});
	element.addEventListener('pointermove', (event) => {
		if (!held) return;
		push = (event.clientX - lastX) * 0.009;
		spun += push;
		lastX = event.clientX;
		if (!motion) {
			pose.turn = -0.42 + spun;
			draw();
		}
	});
	const release = () => { held = false; };
	element.addEventListener('pointerup', release);
	element.addEventListener('pointercancel', release);
	if (!motion) return;

	const { gsap } = window;
	const snip = { open: 0.16 };
	const snipOnce = () => gsap.timeline({ overwrite: true })
		.to(snip, { open: 0.34, duration: 0.3, ease: 'power2.out' })
		.to(snip, { open: 0.02, duration: 0.14, ease: 'power3.in' })
		.to(snip, { open: 0.26, duration: 0.24, ease: 'power2.out' })
		.to(snip, { open: 0.02, duration: 0.13, ease: 'power3.in' })
		.to(snip, { open: 0.16, duration: 0.7, ease: 'power3.out' });
	let snipping = null;
	const cut = () => { if (!snipping?.isActive()) snipping = snipOnce(); };
	element.addEventListener('pointerenter', cut);

	let clock = 0;
	let nextCut = 1.2;
	let lastY = window.scrollY;
	let travelled = 0;
	const tick = (time, delta) => {
		const seconds = Math.min(delta, 50) / 1000;
		clock += seconds;
		// A snip every few seconds, and one for each stretch of page scrolled.
		travelled += Math.abs(window.scrollY - lastY);
		lastY = window.scrollY;
		if (clock > nextCut || travelled > 320) {
			cut();
			travelled = 0;
			nextCut = clock + 5;
		}
		if (!held) {
			spun += push;
			push *= 0.95;
			// Settle facing the front again, the short way round.
			const full = Math.PI * 2;
			const rest = Math.round(spun / full) * full;
			if (Math.abs(push) < 0.004) spun += (rest - spun) * 0.02;
		}
		pose.open = snip.open;
		pose.turn = spun + Math.sin(clock * 0.75) * 0.62;
		pose.tip = 0.06 + Math.sin(clock * 0.53 + 1) * 0.09;
		body.position.y = Math.sin(clock * 0.9) * 0.14;
		draw();
	};
	new IntersectionObserver(([entry]) => {
		gsap.ticker.remove(tick);
		if (entry.isIntersecting) gsap.ticker.add(tick);
	}, { rootMargin: '80px' }).observe(element);
}
