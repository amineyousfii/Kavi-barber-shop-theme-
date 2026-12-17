/* Photos in 3D. They turn slowly, follow a drag, and keep some of the push when let go.
 *
 * Gallery banner: a tall drum of photos, wide enough to run off the top, bottom and right of the banner.
 * Home page (data-shape="ring"): one wide ring of photos, seen from just above.
 */
import * as THREE from '../vendor/three.bundle.min.js?v=2'; // Raise v when the bundle changes.

export default function drum(element, { motion }) {
	const urls = JSON.parse(element.dataset.drum);
	const ring = element.dataset.shape === 'ring';
	const PER_TURN = ring ? 15 : 14;
	const RADIUS = ring ? 6 : 4.5;
	const PHOTO = { height: ring ? 3 : 2.35, gap: 0.1 };
	const STEP = (Math.PI * 2) / PER_TURN;
	const RISE = ring ? 0 : (PHOTO.height + PHOTO.gap) / PER_TURN;

	const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
	renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
	element.append(renderer.domElement);

	const scene = new THREE.Scene();
	const generator = new THREE.PMREMGenerator(renderer);
	scene.environment = generator.fromScene(new THREE.RoomEnvironment(), 0.03).texture;
	generator.dispose();
	const camera = new THREE.PerspectiveCamera(26, 1, 1, 100);

	const tilt = new THREE.Group();
	const spin = new THREE.Group();
	tilt.add(spin);
	scene.add(tilt);

	const count = ring ? PER_TURN : PER_TURN * 4;

	if (ring) {
		// A brass hoop above and below holds the photos.
		const brass = new THREE.MeshStandardMaterial({ color: '#c59b27', metalness: 1, roughness: 0.2, envMapIntensity: 1.35 });
		[1, -1].forEach((side) => {
			const hoop = new THREE.Mesh(new THREE.TorusGeometry(RADIUS, 0.035, 16, 160), brass);
			hoop.rotation.x = Math.PI / 2;
			hoop.position.y = side * (PHOTO.height / 2 + 0.09);
			spin.add(hoop);
		});
	}

	/* Photos */

	const width = STEP * 0.955;
	const shape = new THREE.CylinderGeometry(RADIUS, RADIUS, PHOTO.height, 28, 1, true, -width / 2, width);
	const aspect = (RADIUS * width) / PHOTO.height;
	const pixels = innerWidth < 700 ? 440 : 768;

	/** Fetch and decode away from the main thread, so the page stays smooth. Each photo is loaded once. */
	const textures = urls.map(async (url) => {
		const blob = await (await fetch(url)).blob();
		const image = await createImageBitmap(blob, { resizeWidth: pixels, resizeQuality: 'high' }).catch(() => createImageBitmap(blob));
		const texture = new THREE.Texture(image);
		const ratio = image.width / image.height;
		texture.colorSpace = THREE.SRGBColorSpace;
		texture.anisotropy = 8;
		// Cover the frame, like object-fit: cover. Bitmaps start at the top, so the vertical axis is turned over.
		const across = ratio > aspect ? aspect / ratio : 1;
		const down = ratio > aspect ? 1 : ratio / aspect;
		texture.flipY = false;
		texture.repeat.set(across, -down);
		texture.offset.set((1 - across) / 2, 1 - (1 - down) * 0.62);
		texture.needsUpdate = true;
		renderer.initTexture(texture);
		return {
			front: new THREE.MeshBasicMaterial({ map: texture, side: THREE.FrontSide }),
			back: new THREE.MeshBasicMaterial({ map: texture, side: THREE.BackSide, color: ring ? '#a8868a' : '#7a3a44' }),
		};
	});

	const loaded = Array.from({ length: count }, (_, i) => {
		const photo = new THREE.Group();
		photo.position.y = (i - (count - 1) / 2) * -RISE;
		photo.rotation.y = i * STEP;
		spin.add(photo);
		return textures[i % urls.length].then(({ front, back }) => {
			photo.add(new THREE.Mesh(shape, front), new THREE.Mesh(shape, back));
		}).catch(() => {});
	});

	const resize = () => {
		const box = element.getBoundingClientRect();
		if (!box.width || !box.height) return;
		renderer.setSize(box.width, box.height, false);
		camera.aspect = box.width / box.height;
		// Seen from above, the near edge of the ring hangs low, so the picture is shifted up to centre it.
		if (ring) camera.setViewOffset(box.width, box.height, 0, box.height * 0.1, box.width, box.height);
		// Ring: the whole ring, or on narrow screens the photos nearest to you.
		// Drum: about two rows of photos, with its left edge in view.
		const view = ring
			? Math.max(4.1, Math.min(4.9, (RADIUS * 1.47) / camera.aspect))
			: Math.max(5, (RADIUS * 1.3) / camera.aspect);
		camera.position.z = view / 2 / Math.tan((camera.fov / 2) * (Math.PI / 180)) + RADIUS;
		camera.updateProjectionMatrix();
	};

	tilt.rotation.z = ring ? -0.035 : -0.24;
	tilt.rotation.x = ring ? 0.17 : 0.06;

	const IDLE = ring ? 0.11 : 0.16;
	let speed = IDLE;
	let angle = 0.35;
	let held = false;
	const draw = () => {
		spin.rotation.y = angle;
		renderer.render(scene, camera);
	};

	resize();
	new ResizeObserver(() => {
		resize();
		draw();
	}).observe(element);

	const show = () => {
		draw();
		element.classList.add('is-ready');
	};

	/* Dragging works with or without automatic motion. */

	let lastX = 0;
	let lastTime = 0;
	element.addEventListener('pointerdown', (event) => {
		held = true;
		lastX = event.clientX;
		lastTime = performance.now();
		speed = 0;
		element.setPointerCapture(event.pointerId);
	});
	element.addEventListener('pointermove', (event) => {
		if (!held) return;
		const now = performance.now();
		const moved = (event.clientX - lastX) * 0.0055;
		angle += moved;
		speed = moved / (Math.max(now - lastTime, 8) / 1000);
		lastX = event.clientX;
		lastTime = now;
		if (!motion) draw();
	});
	const release = () => { held = false; };
	element.addEventListener('pointerup', release);
	element.addEventListener('pointercancel', release);

	if (!motion) {
		Promise.all(loaded).then(show);
		return;
	}

	const { gsap } = window;
	const tick = (time, delta) => {
		const seconds = Math.min(delta, 50) / 1000;
		if (!held) {
			const idle = speed < 0 ? -IDLE : IDLE;
			speed += (gsap.utils.clamp(-9, 9, speed) === speed ? idle - speed : idle * 9 - speed) * 0.025;
			angle += speed * seconds;
		}
		draw();
	};

	Promise.all(loaded).then(() => {
		show();
		// Arrive already turning, then settle.
		speed = ring ? 2.2 : 5;
		gsap.from(spin.scale, { x: 0.82, y: 0.82, z: 0.82, duration: 1.6, ease: 'power3.out' });
		new IntersectionObserver(([entry]) => {
			gsap.ticker.remove(tick);
			if (entry.isIntersecting) gsap.ticker.add(tick);
		}).observe(element);
	});
}
