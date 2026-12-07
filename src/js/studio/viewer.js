import {
  prepareSurfaceMaterial,
  snapshotSurface,
  composeSurface,
  applySurface,
  studioEnvironment,
  surfaceAssets,
} from "./surfaces.js";
import { createShoePair } from "./pair.js";
import { resolvePresentation } from "./presentation.js";
import { createAttachmentLayer } from "./accessories.js";
import * as THREE from "../../vendor/three/build/three.module.js";
import { OrbitControls } from "../../vendor/three/addons/controls/OrbitControls.js";
import { GLTFLoader } from "../../vendor/three/addons/loaders/GLTFLoader.js";
import { options, colors, finishes, patterns, visibleComponents, componentSelection } from "./data.js";
export async function createViewer(
  container,
  template,
  { onAutoChange = () => {}, onError = () => {}, onPartSelect = () => {} } = {},
) {
  const presentation = resolvePresentation(template), lighting = presentation.lighting;
  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({
      antialias: true,
      preserveDrawingBuffer: true,
    });
  } catch {
    throw Error(
      "The 3D view is unavailable. Enable hardware acceleration or try another browser, then retry.",
    );
  }
  renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 2));
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = lighting.exposure;
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  const canvas = renderer.domElement;
  canvas.tabIndex = 0;
  canvas.setAttribute("role", "img");
  canvas.setAttribute(
    "aria-label",
    "Interactive left and right shoe pair. Drag or use arrow keys to rotate. Plus and minus zoom. Home resets the view.",
  );
  container.append(canvas);
  const scene = new THREE.Scene();
  scene.background = new THREE.Color(lighting.background);
  const environment = studioEnvironment(renderer);
  scene.environment = environment.texture;
  scene.environmentIntensity = lighting.environmentIntensity;
  const camera = new THREE.PerspectiveCamera(presentation.fieldOfView, 1, 0.05, 100),
    controls = new OrbitControls(camera, canvas);
  controls.enableDamping = true;
  controls.dampingFactor = 0.08;
  controls.enablePan = false;
  controls.minPolarAngle = 0.025;
  controls.maxPolarAngle = Math.PI * 0.96;
  controls.autoRotateSpeed = 0.65;
  canvas.style.touchAction = "pan-y";
  scene.add(new THREE.HemisphereLight(lighting.hemisphere.sky, lighting.hemisphere.ground, lighting.hemisphere.intensity));
  const key = new THREE.DirectionalLight(lighting.key.color, lighting.key.intensity);
  key.position.fromArray(lighting.key.position);
  key.castShadow = true;
  key.shadow.mapSize.set(1024, 1024);
  Object.assign(key.shadow.camera, { left: -4, right: 4, top: 4, bottom: -4 });
  key.shadow.normalBias = 0.025;
  key.shadow.radius = 5;
  scene.add(key);
  const fill = new THREE.DirectionalLight(lighting.fill.color, lighting.fill.intensity);
  fill.position.fromArray(lighting.fill.position);
  scene.add(fill);
  const floor = new THREE.Mesh(
    new THREE.PlaneGeometry(200, 200),
    new THREE.ShadowMaterial({ opacity: lighting.shadowOpacity }),
  );
  floor.rotation.x = -Math.PI / 2;
  floor.position.y = -0.01;
  floor.receiveShadow = true;
  scene.add(floor);
  let disposed = false,
    contextLost = false,
    frame,
    transition = null,
    targetTransition = null,
    last = performance.now(),
    distance = 5,
    modelRadius = 1,
    applyEpoch = 0,
    ready = Promise.resolve(),
    down = null;
  let pair,
    attachments,
    detailFocus = false;
  const meshes = new Map(),
    original = new Map(),
    textures = new Map(),
    reduced = matchMedia("(prefers-reduced-motion: reduce)");
  const pause = () => {
    controls.autoRotate = false;
    transition = null;
    targetTransition = null;
    onAutoChange(false);
  };
  controls.addEventListener("start", pause);
  canvas.addEventListener("webglcontextlost", (e) => {
    e.preventDefault();
    contextLost = true;
    onError(
      "The 3D view was interrupted. Your choices are preserved. Retry to reload the shoe.",
    );
  });
  const framePoints = [],
    modelCenter = new THREE.Vector3();
  // Fit the prepared geometry in camera space instead of padding a bounding sphere.
  function fitDistance(
    direction,
    aspect = camera.aspect,
    target = controls.target,
    fill = presentation.framing.editorFill,
  ) {
    const dir = direction.clone().normalize(),
      right = new THREE.Vector3().crossVectors(camera.up, dir).normalize(),
      up = new THREE.Vector3().crossVectors(dir, right).normalize();
    const vertical = Math.tan(THREE.MathUtils.degToRad(camera.fov / 2)) * fill,
      horizontal = vertical * aspect;
    let fit = 0;
    for (const p of framePoints) {
      const x = p.x - target.x,
        y = p.y - target.y,
        z = p.z - target.z,
        depth = x * dir.x + y * dir.y + z * dir.z;
      fit = Math.max(
        fit,
        Math.abs(x * right.x + y * right.y + z * right.z) / horizontal + depth,
        Math.abs(x * up.x + y * up.y + z * up.z) / vertical + depth,
      );
    }
    return Math.max(fit, modelRadius * 1.1);
  }
  function frameView(direction, {aspect = camera.aspect, fill = presentation.framing.editorFill} = {}) {
    const dir = direction.clone().normalize(),
      right = new THREE.Vector3().crossVectors(camera.up, dir).normalize(),
      up = new THREE.Vector3().crossVectors(dir, right).normalize(),
      target = modelCenter.clone();
    const vTan = Math.tan(THREE.MathUtils.degToRad(camera.fov / 2)),
      hTan = vTan * aspect;
    for (let i = 0; i < 4; i++) {
      const d = fitDistance(dir, aspect, target, fill);
      let minX = Infinity,
        maxX = -Infinity,
        minY = Infinity,
        maxY = -Infinity;
      for (const p of framePoints) {
        const x = p.x - target.x,
          y = p.y - target.y,
          z = p.z - target.z,
          depth = d - x * dir.x - y * dir.y - z * dir.z,
          px = (x * right.x + y * right.y + z * right.z) / (depth * hTan),
          py = (x * up.x + y * up.y + z * up.z) / (depth * vTan);
        minX = Math.min(minX, px);
        maxX = Math.max(maxX, px);
        minY = Math.min(minY, py);
        maxY = Math.max(maxY, py);
      }
      target
        .addScaledVector(right, ((minX + maxX) / 2) * hTan * d)
        .addScaledVector(up, ((minY + maxY) / 2) * vTan * d);
    }
    return { target, distance: fitDistance(dir, aspect, target, fill) };
  }
  const resize = () => {
    const r = container.getBoundingClientRect();
    if (!r.width || !r.height) return;
    const dir = camera.position.clone().sub(controls.target),
      oldFit = framePoints.length ? fitDistance(dir) : 1;
    renderer.setSize(r.width, r.height, false);
    camera.aspect = r.width / r.height;
    camera.updateProjectionMatrix();
    if (framePoints.length && !detailFocus) {
      const nextFit = fitDistance(dir);
      camera.position
        .copy(controls.target)
        .add(dir.multiplyScalar(nextFit / oldFit));
      distance = nextFit;
      if (transition) {
        const direction = transition.clone().sub(controls.target);
        transition
          .copy(controls.target)
          .add(direction.normalize().multiplyScalar(fitDistance(direction)));
      }
      controls.maxDistance = Math.max(modelRadius * 6, nextFit * 3);
      controls.update();
    }
    if (detailFocus && pair) {
      const width = new THREE.Box3()
        .setFromObject(pair.group)
        .getSize(new THREE.Vector3()).x;
      const fit = Math.max(
        3.2,
        fitDistance(dir),
        (width /
          (2 *
            Math.tan(THREE.MathUtils.degToRad(camera.fov / 2)) *
            camera.aspect)) *
          1.25,
      );
      camera.position
        .copy(controls.target)
        .add(dir.normalize().multiplyScalar(fit));
      if (transition)
        transition
          .sub(targetTransition || controls.target)
          .normalize()
          .multiplyScalar(fit)
          .add(targetTransition || controls.target);
      controls.update();
    }
  };
  const observer = new ResizeObserver(resize);
  observer.observe(container);
  resize();
  try {
    const gltf = await new GLTFLoader().loadAsync(template.model);
    pair = createShoePair(gltf.scene, template.components, presentation.pair);
    attachments = await createAttachmentLayer(pair, template);
    const model = pair.group;
    for (const c of visibleComponents(template)) {
      const part = pair.components.get(c.id),
        old = part.material,
        material = prepareSurfaceMaterial(old);
      part.right.material = part.left.material = part.material = material;
      old.dispose();
      meshes.set(c.id, part.right);
      original.set(c.id, snapshotSurface(material));
    }
    // The source is no longer rendered. Textures are retained by the paired materials.
    const geometries = new Set(),
      materials = new Set();
    gltf.scene.traverse((o) => {
      if (o.isMesh) {
        geometries.add(o.geometry);
        materials.add(o.material);
      }
    });
    geometries.forEach((g) => g.dispose());
    materials.forEach((m) => m.dispose());
    scene.add(model);
    const box = new THREE.Box3().setFromObject(model),
      sphere = box.getBoundingSphere(new THREE.Sphere());
    modelCenter.copy(box.getCenter(new THREE.Vector3()));
    controls.target.copy(modelCenter);
    modelRadius = sphere.radius;
    model.updateMatrixWorld(true);
    for (const mesh of pair.pickMeshes) {
      const a = mesh.geometry.attributes.position;
      for (let i = 0; i < a.count; i++)
        framePoints.push(
          new THREE.Vector3()
            .fromBufferAttribute(a, i)
            .applyMatrix4(mesh.matrixWorld),
        );
    }
    const direction = new THREE.Vector3(...presentation.defaultView).normalize();
    const initial = frameView(direction);
    controls.target.copy(initial.target);
    distance = initial.distance;
    controls.minDistance = sphere.radius * 0.95;
    controls.maxDistance = Math.max(sphere.radius * 6, distance * 3);
    camera.position
      .copy(controls.target)
      .add(direction.multiplyScalar(distance));
    controls.update();
  } catch (e) {
    observer.disconnect();
    environment.dispose();
    controls.dispose();
    renderer.dispose();
    canvas.remove();
    throw Error(
      "We could not load this shoe. Check your connection and retry.",
    );
  }
  const presets = {
    front: [0, 0.6, 1],
    side: [-1, 0.65, 0.8],
    outer: [-1, 0.65, 1],
    inner: [1, 0.8, 1],
    rear: [0, 0.55, -1],
    top: [0.001, 1, 0.001],
    bottom: [0.05, -1, 0.2],
    ...presentation.views,
    default: presentation.defaultView,
  };
  function preset(name) {
    pause();
    detailFocus = false;
    const direction = new THREE.Vector3(
        ...(presets[name] || presets.default),
      ).normalize(),
      framing = frameView(direction);
    distance = framing.distance;
    targetTransition = framing.target;
    transition = targetTransition
      .clone()
      .add(direction.multiplyScalar(distance));
    if (reduced.matches) {
      camera.position.copy(transition);
      controls.target.copy(targetTransition);
      targetTransition = null;
      transition = null;
      controls.update();
    }
  }
  function zoom(factor) {
    pause();
    const off = camera.position.clone().sub(controls.target);
    off.setLength(
      THREE.MathUtils.clamp(
        off.length() * factor,
        controls.minDistance,
        controls.maxDistance,
      ),
    );
    camera.position.copy(controls.target).add(off);
    controls.update();
  }
  function focusPart(id, { fromPointer = false } = {}) {
    if (template.presentation?.focusVisibleParts) pause();
    if (id === 1301 || id === 1302) {
      pause();
      detailFocus = true;
      const local =
        id === 1301
          ? new THREE.Vector3(...(attachments.mapping.focus ?? [0.08, 1.03, -0.35]))
          : new THREE.Vector3(...attachments.mapping.eyelet.point);
      const target = new THREE.Vector3();
      for (const [foot, parent] of Object.entries(pair.feet)) {
        const p = local.clone();
        if (foot === "left") p.x = -p.x;
        target.add(parent.localToWorld(p));
      }
      target.multiplyScalar(0.5);
      if (id === 1302) target.lerp(modelCenter, 0.65);
      const direction = (
        id === 1301
          ? new THREE.Vector3(0, 1.5, 1.25)
          : new THREE.Vector3(-1.6, 0.9, 1.5)
      ).normalize();
      const pairWidth = new THREE.Box3()
        .setFromObject(pair.group)
        .getSize(new THREE.Vector3()).x;
      const d = Math.max(
        3.2,
        id === 1301 ? 0 : fitDistance(direction, camera.aspect, target),
        (pairWidth /
          (2 *
            Math.tan(THREE.MathUtils.degToRad(camera.fov / 2)) *
            camera.aspect)) *
          1.25,
      );
      targetTransition = target;
      transition = target.clone().addScaledVector(direction, d);
      if (reduced.matches) {
        camera.position.copy(transition);
        controls.target.copy(target);
        transition = targetTransition = null;
        controls.update();
      }
      return;
    }
    const component = template.components.find(c => c.id === id);
    const visible = () => {
      camera.updateMatrixWorld();
      const ray = new THREE.Raycaster(), p = new THREE.Vector3();
      for (const mesh of [pair.components.get(id)?.right, pair.components.get(id)?.left]) {
        if (!mesh) return false;
        let footVisible = false;
        const a = mesh.geometry.attributes.position;
        for (let i = 0; i < a.count; i += Math.max(1, Math.floor(a.count / 20))) {
          p.fromBufferAttribute(a, i).applyMatrix4(mesh.matrixWorld).project(camera);
          if (Math.abs(p.x) > .88 || Math.abs(p.y) > .88 || p.z > 1) continue;
          ray.setFromCamera(new THREE.Vector2(p.x, p.y), camera);
          const hit = ray.intersectObjects(pair.pickMeshes, false)[0]?.object;
          if (hit?.userData.componentId === id && hit.userData.foot === mesh.userData.foot) {
            footVisible = true;
            break;
          }
        }
        if (!footVisible) return false;
      }
      return true;
    };
    if (!template.presentation?.focusVisibleParts || (!fromPointer && (component?.view === "bottom" || !visible())))
      preset(component?.view);
    for (const m of meshes.values()) m.material.emissive.setHex(0);
    const m = meshes.get(id);
    if (m && !reduced.matches) {
      m.material.emissive.setHex(0x393329);
      setTimeout(() => {
        if (!disposed) m.material.emissive.setHex(0);
      }, 450);
    }
  }
  const raycaster = new THREE.Raycaster();
  canvas.addEventListener(
    "pointerdown",
    (e) => (down = { x: e.clientX, y: e.clientY }),
  );
  canvas.addEventListener("pointercancel", () => (down = null));
  canvas.addEventListener("pointerup", (e) => {
    if (!down) return;
    const start = down;
    down = null;
    if (Math.hypot(e.clientX - start.x, e.clientY - start.y) > 6) return;
    const r = canvas.getBoundingClientRect();
    raycaster.setFromCamera(
      new THREE.Vector2(
        ((e.clientX - r.left) / r.width) * 2 - 1,
        (-(e.clientY - r.top) / r.height) * 2 + 1,
      ),
      camera,
    );
    const hit = raycaster.intersectObjects(
      [...pair.pickMeshes, ...(attachments?.pickMeshes() || [])],
      false,
    )[0];
    if (hit) onPartSelect(hit.object.userData.componentId);
  });
  canvas.addEventListener("keydown", (e) => {
    if (e.key.startsWith("Arrow")) {
      e.preventDefault();
      pause();
      const sp = new THREE.Spherical().setFromVector3(
        camera.position.clone().sub(controls.target),
      );
      sp.theta +=
        e.key === "ArrowLeft" ? 0.12 : e.key === "ArrowRight" ? -0.12 : 0;
      sp.phi = THREE.MathUtils.clamp(
        sp.phi +
          (e.key === "ArrowUp" ? -0.12 : e.key === "ArrowDown" ? 0.12 : 0),
        controls.minPolarAngle,
        controls.maxPolarAngle,
      );
      camera.position
        .copy(controls.target)
        .add(new THREE.Vector3().setFromSpherical(sp));
      controls.update();
    } else if (["+", "=", "-", "Home"].includes(e.key)) {
      e.preventDefault();
      e.key === "Home" ? preset("default") : zoom(e.key === "-" ? 1.15 : 0.85);
    }
  });
  function texture(url, isColor, repeat = false) {
    if (!textures.has(url))
      textures.set(
        url,
        new THREE.TextureLoader()
          .loadAsync(url)
          .then((t) => {
            t.flipY = false;
            if (repeat) t.wrapS = t.wrapT = THREE.RepeatWrapping;
            t.colorSpace = isColor ? THREE.SRGBColorSpace : THREE.NoColorSpace;
            t.anisotropy = Math.min(
              8,
              renderer.capabilities.getMaxAnisotropy(),
            );
            return t;
          })
          .catch(() => {
            textures.delete(url);
            throw Error(
              "This surface could not load. Retry your choice before saving.",
            );
          }),
      );
    return textures.get(url);
  }
  function apply(config) {
    if (template.presentation?.focusVisibleParts && transition) pause();
    if (contextLost) {
      ready = Promise.reject(
        Error("Retry the 3D view before saving this design."),
      );
      return ready;
    }
    const epoch = ++applyEpoch;
    let accessoryPlan;
    try {
      accessoryPlan = attachments?.prepare(config);
    } catch (error) {
      return (ready = Promise.reject(error));
    }
    ready = Promise.all(
      visibleComponents(template).map(async (c) => {
        const row = componentSelection(config,c),
          choice = (id, kind) =>
            options.find(
              (o) =>
                o.id === id &&
                o.componentId === c.id &&
                o.kind === kind &&
                o.enabled,
            );
        const co = choice(row?.colorOptionId, "color"),
          fo = choice(row?.finishOptionId, "finish"),
          po = choice(row?.patternOptionId, "pattern");
        return {
          id: c.id,
          surface: await composeSurface({
            base: original.get(c.id),
            finish: finishes.find((f) => f.id === fo?.finishId) || finishes[0],
            pattern:
              patterns.find((p) => p.id === po?.patternId) || patterns[0],
            color: colors.find((c) => c.id === co?.colorId) || colors[0],
            preserveBaseColor: !template.replaceBaseColor || co?.preserveSource === true,
            toneBaseHex: co?.hex,
            toneMode: row?.patternToneMode || "auto",
            surfaceSettings: template.surface,
            materialProfile: c.materialProfile,
            texture,
          }),
        };
      }),
    )
      .then((prepared) => {
        if (disposed || epoch !== applyEpoch) {
          attachments?.discard(accessoryPlan);
          return { applied: false };
        }
        for (const { id, surface } of prepared)
          applySurface(meshes.get(id).material, surface);
        attachments?.commit(accessoryPlan);
        renderer.render(scene, camera);
        return { applied: true };
      })
      .catch((error) => {
        attachments?.discard(accessoryPlan);
        throw error;
      });
    return ready;
  }
  function tick(time) {
    if (disposed) return;
    const delta = Math.min((time - last) / 1000, 0.1);
    last = time;
    if (transition) {
      const amount = 1 - Math.exp(-delta * 10),
        destination = targetTransition || controls.target;
      const offset = camera.position.clone().sub(controls.target),
        endOffset = transition.clone().sub(destination),
        direction = offset.clone().normalize();
      const turn = new THREE.Quaternion().setFromUnitVectors(
        direction,
        endOffset.clone().normalize(),
      );
      direction
        .applyQuaternion(new THREE.Quaternion().slerp(turn, amount))
        .normalize();
      if (targetTransition) controls.target.lerp(targetTransition, amount);
      const fitted = detailFocus ? 0 : fitDistance(direction),
        nextDistance = Math.max(
          THREE.MathUtils.lerp(offset.length(), endOffset.length(), amount),
          fitted,
        );
      camera.position
        .copy(controls.target)
        .add(direction.multiplyScalar(nextDistance));
      if (camera.position.distanceTo(transition) < 0.003) {
        camera.position.copy(transition);
        if (targetTransition) controls.target.copy(targetTransition);
        targetTransition = null;
        transition = null;
      }
    }
    controls.update(delta);
    if (!document.hidden && container.clientWidth && container.clientHeight)
      renderer.render(scene, camera);
    frame = requestAnimationFrame(tick);
  }
  frame = requestAnimationFrame(tick);
  // Warm reusable assets; failed preloads remain retryable and never change the working surface.
  Promise.allSettled(
    Object.entries(surfaceAssets).map(([key, url]) =>
      texture(
        url,
        key === "base" || key.endsWith("Color"),
        key.endsWith("Color") || key.endsWith("Normal"),
      ),
    ),
  );
  return {
    inspectAccessories: () => attachments?.inspect() || [],
    // Pixel visibility, rather than bounding-box fit alone, detects one foot
    // hiding behind the other in presentation regression checks.
    pairVisibility() {
      const maskScene = new THREE.Scene();
      maskScene.background = new THREE.Color(0);
      const materials = [0xff0000, 0x00ff00].map(color => new THREE.MeshBasicMaterial({color, toneMapped:false, side:THREE.DoubleSide}));
      const feet = {right:[],left:[]};
      for (const original of pair.pickMeshes) {
        const foot = original.userData.foot;
        const mesh = new THREE.Mesh(original.geometry, materials[foot === "right" ? 0 : 1]);
        mesh.applyMatrix4(original.matrixWorld); maskScene.add(mesh); feet[foot].push(mesh);
      }
      const width = 160, height = Math.max(64, Math.round(width / camera.aspect));
      const target = new THREE.WebGLRenderTarget(width, height), previous = renderer.getRenderTarget();
      const pixels = new Uint8Array(width * height * 4);
      const count = () => {
        renderer.setRenderTarget(target); renderer.render(maskScene,camera);
        renderer.readRenderTargetPixels(target,0,0,width,height,pixels);
        const counts = {right:0,left:0};
        for (let i=0;i<pixels.length;i+=4) {
          if (pixels[i]>200 && pixels[i+1]<20) counts.right++;
          if (pixels[i+1]>200 && pixels[i]<20) counts.left++;
        }
        return counts;
      };
      try {
        const combined = count(), result = {};
        for (const foot of ["right","left"]) {
          maskScene.children.forEach(m => m.visible = feet[foot].includes(m));
          const isolated = count()[foot];
          result[foot] = {pixels:combined[foot],visibleFraction:isolated ? combined[foot]/isolated : 0};
        }
        return result;
      } finally { renderer.setRenderTarget(previous); target.dispose(); materials.forEach(m=>m.dispose()); }
    },
    // Deterministic asset-review camera; does not affect saved configuration.
    focusTongue(foot = "right") {
      pause();
      detailFocus = true;
      transition = targetTransition = null;
      const target = new THREE.Vector3(
        0.08 * (foot === "left" ? -1 : 1),
        1.01,
        -0.35,
      );
      pair.feet[foot].localToWorld(target);
      controls.target.copy(target);
      camera.position
        .copy(target)
        .addScaledVector(new THREE.Vector3(0, 1.5, 1.1).normalize(), 1.05);
      controls.update();
      renderer.render(scene, camera);
    },
    focusAttachment(foot = "right", view = "three-quarter") {
      pause();
      detailFocus = true;
      transition = targetTransition = null;
      const anchor = attachments.mapping.eyelet.point;
      const target = new THREE.Vector3(
        anchor[0] * (foot === "left" ? -1 : 1),
        anchor[1] - 0.11,
        anchor[2],
      );
      pair.feet[foot].localToWorld(target);
      const direction = new THREE.Vector3(
        foot === "left" ? 1 : -1,
        0.22,
        view === "side" ? 0.05 : 0.8,
      ).normalize();
      controls.target.copy(target);
      camera.position
        .copy(target)
        .addScaledVector(direction, view === "side" ? 1.05 : 1.35);
      controls.update();
      renderer.render(scene, camera);
    },
    apply,
    readyMaterials: () =>
      contextLost
        ? Promise.reject(Error("Retry the 3D view before saving this design."))
        : ready,
    focusPart,
    preset,
    zoom,
    reset: () => preset("default"),
    setAuto(v) {
      transition = null;
      controls.autoRotate = !!v && !reduced.matches;
      onAutoChange(controls.autoRotate);
    },
    capture({view = presentation.canonicalPreviews ? "default" : "current", purpose = "preview", width = 640, height = 640, format = "image/jpeg"} = {}) {
      if (contextLost)
        throw Error("Retry the 3D view before capturing this design.");
      for (const mesh of meshes.values()) mesh.material.emissive.setHex(0);
      // Product previews have a canonical view independent of component inspection.
      // Use the same camera/lighting profile, with aspect-specific framing only.
      const previewCamera = camera.clone();
      previewCamera.aspect = width / height;
      previewCamera.updateProjectionMatrix();
      const direction = view === "default" ? new THREE.Vector3(...presentation.defaultView).normalize() : camera.position
          .clone()
          .sub(controls.target)
          .normalize(),
        framing = frameView(direction, {aspect:previewCamera.aspect, fill:purpose === "card" ? presentation.framing.cardFill : presentation.framing.previewFill});
      previewCamera.position
        .copy(framing.target)
        .add(direction.multiplyScalar(framing.distance));
      previewCamera.lookAt(framing.target);
      const out = document.createElement("canvas");
      out.width = width; out.height = height;
      const ctx = out.getContext("2d");
      // A square viewport avoids stretching even when the live canvas is very wide.
      const currentSize = renderer.getSize(new THREE.Vector2());
      const ratio = renderer.getPixelRatio();
      renderer.setPixelRatio(1);
      renderer.setSize(width, height, false);
      renderer.render(scene, previewCamera);
      ctx.drawImage(canvas, 0, 0, width, height);
      renderer.setPixelRatio(ratio);
      renderer.setSize(currentSize.x, currentSize.y, false);
      renderer.render(scene, camera);
      return out.toDataURL(format, 0.85);
    },
    viewState: () => ({
      projectedBounds: (() => {
        camera.updateMatrixWorld();
        const b = { minX: 1, maxX: -1, minY: 1, maxY: -1 };
        const v = new THREE.Vector3();
        for (const p of framePoints) {
          v.copy(p).project(camera);
          b.minX = Math.min(b.minX, v.x);
          b.maxX = Math.max(b.maxX, v.x);
          b.minY = Math.min(b.minY, v.y);
          b.maxY = Math.max(b.maxY, v.y);
        }
        return b;
      })(),
      feet: Object.entries(pair.feet).map(([foot, group]) => {
        const b = new THREE.Box3().setFromObject(group);
        return { foot, min: b.min.toArray(), max: b.max.toArray() };
      }),
      center: modelCenter.toArray(),
      target: controls.target.toArray(),
      position: camera.position.toArray(),
      autoRotate: controls.autoRotate,
      minDistance: controls.minDistance,
      maxDistance: controls.maxDistance,
      distance: camera.position.distanceTo(controls.target),
    }),
    inspect: () =>
      [...meshes].map(([componentId, m]) => ({
        componentId,
        name: m.name,
        feet: [
          pair.components.get(componentId).right,
          pair.components.get(componentId).left,
        ].map((mesh) => ({
          foot: mesh.userData.foot,
          componentId: mesh.userData.componentId,
          name: mesh.name,
          materialUUID: mesh.material.uuid,
          color: mesh.material.color.getHexString(),
          appearance: { ...mesh.material.userData.appearance },
          baseSource: mesh.material.map?.image?.src || "embedded",
          normalSource: mesh.material.normalMap?.image?.src || "embedded",
          roughness: mesh.material.roughness,
          worldDeterminant: mesh.matrixWorld.determinant(),
          bounds: (() => {
            const b = new THREE.Box3().setFromObject(mesh);
            return { min: b.min.toArray(), max: b.max.toArray() };
          })(),
        })),
        materialUUID: m.material.uuid,
        color: m.material.color.getHexString(),
        appearance: { ...m.material.userData.appearance },
        specularIntensity: m.material.specularIntensity,
        detailNormalSource:
          m.material.userData.surfaceUniforms.sfDetailNormal.value?.image
            ?.src || "embedded",
        textures: !!m.material.map,
        normalMap: !!m.material.normalMap,
        baseSource: m.material.map?.image?.src || "embedded",
        normalSource: m.material.normalMap?.image?.src || "embedded",
        roughness: m.material.roughness,
      })),
    dispose() {
      attachments?.dispose();
      disposed = true;
      cancelAnimationFrame(frame);
      observer.disconnect();
      controls.dispose();
      const geometries = new Set(),
        materials = new Set();
      scene.traverse((o) => {
        if (o.isMesh) {
          geometries.add(o.geometry);
          materials.add(o.material);
        }
      });
      geometries.forEach((g) => g.dispose());
      materials.forEach((m) => m.dispose());
      for (const p of textures.values())
        p.then((t) => t.dispose()).catch(() => {});
      environment.dispose();
      renderer.dispose();
      canvas.remove();
    },
  };
}
