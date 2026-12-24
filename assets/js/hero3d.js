/*
 * مشهد الـ 3D في واجهة بن ياسين
 * قدر ومقلاة وترمس وكوب بألوان الهوية، تطفو بهدوء وتميل مع الماوس أو اللمس.
 * يُحمّل بعد ظهور الصفحة، ويتوقف خارج الشاشة، ويبقى الشعار الثابت بديلاً إذا تعذّر الـ 3D.
 */
const art = document.querySelector('.hero-art');
const stage = art && art.querySelector('.stage');

const reduce = matchMedia('(prefers-reduced-motion: reduce)');
const saveData = !!(navigator.connection && navigator.connection.saveData);

function webglOK() {
  try {
    const c = document.createElement('canvas');
    return !!(window.WebGLRenderingContext && (c.getContext('webgl2') || c.getContext('webgl')));
  } catch (e) { return false; }
}

if (stage && !saveData && webglOK()) {
  const start = () => import(stage.dataset.three).then(init).catch(() => { /* يبقى الشعار الثابت */ });
  if (document.readyState === 'complete') idle(start); else addEventListener('load', () => idle(start), { once: true });
}

function idle(fn) {
  (window.requestIdleCallback || (f => setTimeout(f, 200)))(fn, { timeout: 1500 });
}

function isDark() {
  const t = document.documentElement.dataset.theme;
  return (t || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')) === 'dark';
}

function init(THREE) {
  const BRAND = { navy: 0x0b2c78, navyDeep: 0x001745, orange: 0xfc6901, white: 0xf4f6fa };

  /* ---------- الرسام والمشهد ---------- */
  const small = Math.min(innerWidth, innerHeight) < 600;
  const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
  renderer.setPixelRatio(Math.min(devicePixelRatio || 1, small ? 1.5 : 1.75));
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.05;
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  stage.appendChild(renderer.domElement);
  renderer.domElement.setAttribute('aria-hidden', 'true');

  const scene = new THREE.Scene();

  /* انعكاسات ناعمة من بيئة صغيرة مولّدة بالكود (بدون ملفات خارجية) */
  const pmrem = new THREE.PMREMGenerator(renderer);
  const env = new THREE.Scene();
  env.add(new THREE.Mesh(new THREE.SphereGeometry(20, 24, 16), new THREE.MeshBasicMaterial({ color: 0x0a1c4f, side: THREE.BackSide })));
  const card = (color, w, h, pos, rot) => {
    const m = new THREE.Mesh(new THREE.PlaneGeometry(w, h), new THREE.MeshBasicMaterial({ color, side: THREE.DoubleSide }));
    m.position.set(...pos); m.lookAt(0, 0, 0); if (rot) m.rotateZ(rot);
    env.add(m);
  };
  card(0xffffff, 10, 6, [6, 9, 8]);          // ضوء أبيض علوي
  card(0xfff1e0, 6, 10, [10, 2, -2]);        // جانب دافئ
  card(0xfc6901, 12, 2, [-9, 1, -6], 0.3);   // شريط برتقالي يعطي لمعة الهوية
  card(0x8fb2ff, 6, 6, [-8, -2, 6]);         // تعبئة زرقاء
  scene.environment = pmrem.fromScene(env, 0.035).texture;
  pmrem.dispose();

  /* ---------- الكاميرا ---------- */
  const camera = new THREE.PerspectiveCamera(32, 1, 0.1, 60);
  const CAM = new THREE.Vector3(0, 1.2, 9);
  const LOOK = new THREE.Vector3(0, 0.2, 0);
  camera.position.copy(CAM);
  camera.lookAt(LOOK);

  /* ---------- الإضاءة ---------- */
  const hemi = new THREE.HemisphereLight(0xffffff, BRAND.navyDeep, 0.6);
  scene.add(hemi);
  const key = new THREE.DirectionalLight(0xfff1e0, 2.2);
  key.position.set(4, 6, 5);
  key.castShadow = true;
  key.shadow.mapSize.set(1024, 1024);
  key.shadow.camera.left = -5; key.shadow.camera.right = 5;
  key.shadow.camera.top = 5; key.shadow.camera.bottom = -5;
  key.shadow.camera.near = 1; key.shadow.camera.far = 20;
  key.shadow.radius = 6; key.shadow.bias = -0.0008;
  scene.add(key);
  const rim = new THREE.DirectionalLight(BRAND.orange, 1.2);
  rim.position.set(-5, 2, -4);
  scene.add(rim);
  const fill = new THREE.DirectionalLight(0x8fb2ff, 0.5);
  fill.position.set(-3, -1, 4);
  scene.add(fill);

  const ground = new THREE.Mesh(new THREE.PlaneGeometry(14, 14), new THREE.ShadowMaterial({ opacity: 0.18 }));
  ground.rotation.x = -Math.PI / 2;
  ground.position.y = -1.04;
  ground.receiveShadow = true;
  scene.add(ground);

  /* ---------- الخامات ---------- */
  const enamel = new THREE.MeshPhysicalMaterial({ color: BRAND.navy, roughness: 0.32, metalness: 0.25, clearcoat: 1, clearcoatRoughness: 0.18 });
  const granite = new THREE.MeshStandardMaterial({ color: 0x0c1a3d, roughness: 0.75, metalness: 0.15 });
  const steel = new THREE.MeshStandardMaterial({ color: 0xd9dee8, roughness: 0.25, metalness: 0.9 });
  const orange = new THREE.MeshPhysicalMaterial({ color: BRAND.orange, roughness: 0.35, metalness: 0.1, clearcoat: 0.6, clearcoatRoughness: 0.3 });
  const porcelain = new THREE.MeshPhysicalMaterial({ color: BRAND.white, roughness: 0.28, metalness: 0, clearcoat: 0.8, clearcoatRoughness: 0.2 });

  const shadowy = o => { o.traverse(m => { if (m.isMesh) { m.castShadow = true; m.receiveShadow = true; } }); return o; };
  const lathe = (pts, mat, seg = 64) => new THREE.Mesh(new THREE.LatheGeometry(pts.map(([x, y]) => new THREE.Vector2(x, y)), seg), mat);

  /* القدر */
  function makePot() {
    const g = new THREE.Group();
    // جسم بجدار سميك: خارج ثم داخل
    g.add(lathe([[0, 0], [0.92, 0], [1.0, 0.08], [1.02, 0.25], [1.02, 1.0], [1.06, 1.04], [1.06, 1.08], [0.97, 1.08], [0.96, 1.0], [0.96, 0.12], [0, 0.1]], enamel));
    const band = new THREE.Mesh(new THREE.TorusGeometry(1.035, 0.025, 12, 72), orange);
    band.rotation.x = Math.PI / 2; band.position.y = 0.9; g.add(band);
    // الغطاء
    const lid = new THREE.Group();
    lid.add(lathe([[0, 0.34], [0.35, 0.3], [0.8, 0.16], [1.04, 0.03], [1.06, 0], [0, 0]], enamel));
    const knob = lathe([[0, 0], [0.13, 0], [0.16, 0.06], [0.12, 0.16], [0.18, 0.22], [0.16, 0.3], [0, 0.32]], orange, 32);
    knob.position.y = 0.32; lid.add(knob);
    lid.position.y = 1.08; g.add(lid);
    // المقابض
    for (const s of [-1, 1]) {
      const h = new THREE.Mesh(new THREE.TorusGeometry(0.2, 0.05, 12, 24, Math.PI), steel);
      h.rotation.z = s > 0 ? -Math.PI / 2 : Math.PI / 2;
      h.position.set(s * 1.02, 0.82, 0); g.add(h);
    }
    return shadowy(g);
  }

  /* المقلاة */
  function makePan() {
    const g = new THREE.Group();
    g.add(lathe([[0, 0], [0.82, 0], [1.0, 0.06], [1.12, 0.3], [1.16, 0.36], [1.1, 0.36], [1.06, 0.3], [0.94, 0.1], [0, 0.07]], enamel));
    const inner = lathe([[0, 0.075], [0.92, 0.1], [1.04, 0.29], [1.05, 0.3]], granite);
    g.add(inner);
    const arm = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.07, 0.7, 16), steel);
    arm.rotation.z = Math.PI / 2; arm.position.set(1.45, 0.3, 0); g.add(arm);
    const grip = new THREE.Mesh(new THREE.CapsuleGeometry(0.09, 0.9, 6, 16), orange);
    grip.rotation.z = Math.PI / 2; grip.position.set(2.15, 0.33, 0); g.add(grip);
    return shadowy(g);
  }

  /* الترمس */
  function makeThermos() {
    const g = new THREE.Group();
    g.add(lathe([[0, 0], [0.38, 0], [0.42, 0.05], [0.42, 1.25], [0.34, 1.42], [0.3, 1.5], [0, 1.5]], orange));
    const band = lathe([[0.425, 0.32], [0.425, 0.5]], enamel); g.add(band);
    const cap = lathe([[0, 1.48], [0.31, 1.48], [0.33, 1.52], [0.33, 1.84], [0.3, 1.88], [0, 1.88]], steel, 48);
    g.add(cap);
    return shadowy(g);
  }

  /* الكوب */
  function makeMug() {
    const g = new THREE.Group();
    g.add(lathe([[0, 0], [0.4, 0], [0.44, 0.04], [0.46, 0.7], [0.42, 0.72], [0.4, 0.08], [0, 0.07]], porcelain));
    const coffee = new THREE.Mesh(new THREE.CircleGeometry(0.405, 40), new THREE.MeshStandardMaterial({ color: 0x5a2e12, roughness: 0.2 }));
    coffee.rotation.x = -Math.PI / 2; coffee.position.y = 0.6; g.add(coffee);
    const h = new THREE.Mesh(new THREE.TorusGeometry(0.2, 0.05, 12, 24, Math.PI * 1.25), porcelain);
    h.rotation.z = -Math.PI * 0.62; h.position.set(0.5, 0.38, 0); g.add(h);
    const ring = new THREE.Mesh(new THREE.TorusGeometry(0.455, 0.018, 10, 48), orange);
    ring.rotation.x = Math.PI / 2; ring.position.y = 0.5; g.add(ring);
    return shadowy(g);
  }

  /* الشرطتان المائلتان من الشعار */
  function makeSlashes() {
    const g = new THREE.Group();
    const a = new THREE.Mesh(new THREE.BoxGeometry(4.6, 0.26, 0.12), new THREE.MeshStandardMaterial({ color: BRAND.orange, roughness: 0.4, emissive: BRAND.orange, emissiveIntensity: 0.25 }));
    const b = new THREE.Mesh(new THREE.BoxGeometry(2.8, 0.1, 0.08), new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.5, emissive: 0xffffff, emissiveIntensity: 0.15 }));
    a.position.set(-0.4, 0, 0); b.position.set(-0.2, -0.42, 0);
    g.add(a, b);
    g.rotation.z = 0.33;
    g.position.set(-0.6, -0.55, -2.6);
    return g;
  }

  const items = [
    { o: makePot(),     p: [0.05, -1.3, 0.2],   r: [0.08, -0.35, 0],    s: 1,    ph: 0 },
    { o: makePan(),     p: [-1.45, 0.2, -1.6], r: [0.55, 0.5, -0.22],  s: 0.82, ph: 1.7 },
    { o: makeThermos(), p: [1.95, -1.05, -0.9], r: [0.04, 0.4, -0.08],  s: 0.95, ph: 3.1 },
    { o: makeMug(),     p: [1.2, -1.32, 1.25],  r: [0.12, -0.9, 0.02],  s: 0.9,  ph: 4.4 },
  ];
  const group = new THREE.Group();
  for (const it of items) {
    it.o.position.set(...it.p); it.o.rotation.set(...it.r); it.o.scale.setScalar(it.s);
    it.base = { y: it.p[1], ry: it.r[1] };
    group.add(it.o);
  }
  group.add(makeSlashes());
  const BASE_Y = 0.28;
  group.position.x = 0.15;
  scene.add(group);

  /* ---------- الثيم ---------- */
  const applyTheme = dark => {
    hemi.intensity = dark ? 0.35 : 0.6;
    rim.intensity = dark ? 1.7 : 1.2;
    ground.material.opacity = dark ? 0.28 : 0.18;
    requestRender();
  };
  addEventListener('by:theme', e => applyTheme(e.detail.dark));

  /* ---------- الحجم ---------- */
  const resize = () => {
    const w = stage.clientWidth || 1, h = stage.clientHeight || 1;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    requestRender();
  };
  new ResizeObserver(resize).observe(stage);

  /* ---------- تتبع الماوس واللمس (بتخفيف سلس) ---------- */
  const target = { x: 0, y: 0 }, cur = { x: 0, y: 0 };
  const hero = art.closest('.hero') || art;
  hero.addEventListener('pointermove', e => {
    const r = stage.getBoundingClientRect();
    target.x = Math.max(-1, Math.min(1, ((e.clientX - r.left) / r.width) * 2 - 1));
    target.y = Math.max(-1, Math.min(1, ((e.clientY - r.top) / r.height) * 2 - 1));
    wake();
  }, { passive: true });
  hero.addEventListener('pointerleave', () => { target.x = 0; target.y = 0; wake(); });

  /* ---------- الحلقة: تعمل فقط والمشهد ظاهر ---------- */
  const clock = new THREE.Clock();
  const INTRO = 1.2;                 // ثانية، مرة واحدة
  const expoOut = t => (t >= 1 ? 1 : 1 - Math.pow(2, -10 * t));
  let visible = true, running = false, introT = reduce.matches ? INTRO : 0, frameReq = 0;

  function frame() {
    running = false;
    if (!visible || document.hidden) return;
    const dt = Math.min(clock.getDelta(), 0.05);
    const t = clock.elapsedTime;
    const still = reduce.matches;

    // الظهور الأول
    introT = Math.min(INTRO, introT + dt);
    const k = expoOut(introT / INTRO);
    group.scale.setScalar(0.92 + 0.08 * k);
    group.position.y = BASE_Y - 0.4 * (1 - k);

    // الطفو: دورة كل 6 ثوانٍ
    for (const it of items) {
      const w = (t * Math.PI * 2) / 6 + it.ph;
      it.o.position.y = it.base.y + (still ? 0 : Math.sin(w) * 0.08);
      it.o.rotation.y = it.base.ry + (still ? 0 : Math.sin(w * 0.5) * 0.08);
    }

    // الميل مع المؤشر: تخفيف مستقل عن سرعة الشاشة
    const a = 1 - Math.pow(1 - 0.06, dt * 60);
    cur.x += (target.x - cur.x) * a;
    cur.y += (target.y - cur.y) * a;
    camera.position.set(CAM.x + cur.x * 0.35, CAM.y - cur.y * 0.2, CAM.z);
    camera.lookAt(LOOK);

    renderer.render(scene, camera);

    const settling = introT < INTRO || Math.abs(target.x - cur.x) > 0.001 || Math.abs(target.y - cur.y) > 0.001;
    if (!still || settling) loop();
  }
  function loop() { if (!running) { running = true; frameReq = requestAnimationFrame(frame); } }
  function wake() { if (visible && !document.hidden) { clock.getDelta(); loop(); } }
  function requestRender() { wake(); }

  new IntersectionObserver(([e]) => { visible = e.isIntersecting; if (visible) wake(); }, { threshold: 0.01 }).observe(stage);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) wake(); });
  reduce.addEventListener?.('change', wake);

  applyTheme(isDark());
  resize();
  clock.start();
  // نُظهر المشهد بعد أول رسم حتى لا يظهر مربع فارغ
  renderer.render(scene, camera);
  requestAnimationFrame(() => { art.classList.add('is-3d'); loop(); });
}
