import * as THREE from "../../vendor/three/build/three.module.js";
import { asset } from "./data.js";
import {
  accessoryConfig,
  accessoryChoice,
  validateAccessories,
} from "./accessory-data.js";

const disposeObject = (object) => {
  const geometries = new Set(),
    materials = new Set();
  object.traverse((o) => {
    if (o.isMesh) {
      geometries.add(o.geometry);
      for (const m of Array.isArray(o.material) ? o.material : [o.material])
        materials.add(m);
    }
  });
  geometries.forEach((g) => g.dispose());
  materials.forEach((m) => m.dispose());
};
const canvasTexture = (canvas) => {
  const t = new THREE.CanvasTexture(canvas);
  t.colorSpace = THREE.SRGBColorSpace;
  t.anisotropy = 4;
  return t;
};
export function labelTexture(logo, style, treatment) {
  const canvas = document.createElement("canvas");
  canvas.width = 1024;
  canvas.height = style === "full" ? 342 : 768;
  const ctx = canvas.getContext("2d"),
    dark = treatment === "white";
  const artwork = document.createElement("canvas");
  artwork.width = logo.width;
  artwork.height = logo.height;
  const ink = artwork.getContext("2d");
  ink.drawImage(logo, 0, 0);
  if (dark) {
    ink.globalCompositeOperation = "source-in";
    ink.fillStyle = "#fff";
    ink.fillRect(0, 0, artwork.width, artwork.height);
  }
  const source =
    style === "full" ? [0, 0, logo.width, logo.height] : [0, 0, 500, 327];
  const width = style === "full" ? 880 : 650,
    height = (width * source[3]) / source[2];
  ctx.drawImage(
    artwork,
    ...source,
    (canvas.width - width) / 2,
    (canvas.height - height) / 2,
    width,
    height,
  );
  return canvasTexture(canvas);
}

function engravingTexture(logo, heightOnly = false, dark = false) {
  const canvas = document.createElement("canvas");
  canvas.width = 1024;
  canvas.height = 256;
  const ctx = canvas.getContext("2d");
  ctx.fillStyle = heightOnly ? "#fff" : dark ? "#222326" : "#d3d3d3";
  ctx.fillRect(0, 0, 1024, 256);
  ctx.globalAlpha = heightOnly ? 1 : 0.65;
  if (dark && !heightOnly) {
    const ink = document.createElement("canvas");
    ink.width = logo.width;
    ink.height = logo.height;
    const ic = ink.getContext("2d");
    ic.drawImage(logo, 0, 0);
    ic.globalCompositeOperation = "source-in";
    ic.fillStyle = "#787a7d";
    ic.fillRect(0, 0, ink.width, ink.height);
    ctx.drawImage(ink, 110, 63, 804, 130);
  } else ctx.drawImage(logo, 110, 63, 804, 130);
  const texture = canvasTexture(canvas);
  if (heightOnly) texture.colorSpace = THREE.NoColorSpace;
  return texture;
}

// Real plate/extruded-symbol/ring geometry, also used to render the product thumbnails.
export function createCharm(key, finish, symbol, logo) {
  const group = new THREE.Group();
  group.name = "veltra_charm_" + key;
  if (key === "none") return group;
  const material = new THREE.MeshStandardMaterial({
    color: finish.color,
    metalness: finish.metalness,
    roughness: finish.roughness,
  });
  const add = (geometry) => {
    const mesh = new THREE.Mesh(geometry, material);
    mesh.castShadow = mesh.receiveShadow = true;
    group.add(mesh);
    return mesh;
  };
  if (key === "icon") {
    const shapes = symbol.contours.map(
      (contour) =>
        new THREE.Shape(
          contour.map(
            ([x, y]) => new THREE.Vector2(x * 0.18, (y * 0.18) / symbol.aspect),
          ),
        ),
    );
    const geometry = new THREE.ExtrudeGeometry(shapes, {
      depth: 0.012,
      bevelEnabled: true,
      bevelSegments: 1,
      steps: 1,
      bevelSize: 0.0015,
      bevelThickness: 0.0015,
      curveSegments: 1,
    });
    geometry.translate(0, 0, -0.006);
    add(geometry);
    // Thin rear supports join the official mark's separated strokes into one casting.
    for (const side of [-1, 1]) {
      const support = add(new THREE.BoxGeometry(0.005, 0.017, 0.005));
      support.position.set(side * 0.054, 0.017, -0.009);
      support.name = "rear_symbol_support";
    }
    const yoke = add(
      new THREE.TubeGeometry(
        new THREE.CatmullRomCurve3([
          new THREE.Vector3(-0.065, 0.046, -0.009),
          new THREE.Vector3(0, 0.053, -0.009),
          new THREE.Vector3(0.045, 0.046, -0.009),
        ]),
        16,
        0.0035,
        6,
        false,
      ),
    );
    yoke.name = "rear_symbol_yoke";
  } else if (key === "bar") {
    const texture = engravingTexture(logo, false, finish.key === "black"),
      bump = engravingTexture(logo, true);
    // The mark is a surface engraving on a solid 3D bar, never a camera-facing sprite.
    const engraved = material.clone();
    engraved.map = texture;
    engraved.bumpMap = bump;
    engraved.bumpScale = 0.0008;
    if (finish.key === "black") engraved.color.setHex(0xffffff);
    engraved.userData.ownedTextures = [texture, bump];
    const mesh = new THREE.Mesh(new THREE.BoxGeometry(0.28, 0.066, 0.012), [
      material,
      material,
      material,
      material,
      engraved,
      material,
    ]);
    mesh.castShadow = mesh.receiveShadow = true;
    group.add(mesh);
  } else if (key === "loop") {
    add(new THREE.TorusGeometry(0.058, 0.009, 8, 40));
  } else throw Error("Unprepared charm geometry.");
  // Rear eyelets wrap around the transverse lace and keep the ornament seated.
  for (const x of key === "bar" ? [-0.046, 0.046] : []) {
    const loop = add(new THREE.TorusGeometry(0.025, 0.004, 6, 20));
    loop.rotation.y = Math.PI / 2;
    loop.position.set(x, 0, -0.022);
  }
  if (key !== "bar") {
    const bail = add(new THREE.TorusGeometry(0.014, 0.004, 8, 24));
    bail.position.y = key === "loop" ? 0.071 : 0.067;
    bail.name = "pendant_bail";
  }
  return group;
}

function hangingCharm(charm, finish, symbol, logo, anchor, mirrored) {
  const group = new THREE.Group();
  group.name = "veltra_charm_" + charm;
  const sign = mirrored ? -1 : 1;
  const reflect = (p) => new THREE.Vector3(p[0] * sign, p[1], p[2]);
  const e = reflect(anchor.point);
  // Upright pendant rests outside the sampled outer panel, under gravity.
  const rest = reflect(anchor.pendant);
  rest.x -= anchor.pendantClearance * sign;
  const ornament = createCharm(charm, finish, symbol, logo);
  const x = new THREE.Vector3(0, 0, sign),
    y = new THREE.Vector3(0, 1, 0);
  const normal = new THREE.Vector3().crossVectors(x, y);
  ornament.quaternion.setFromRotationMatrix(
    new THREE.Matrix4().makeBasis(x, y, normal),
  );
  ornament.position.copy(rest);
  group.position.copy(e);
  ornament.position.sub(e);
  group.add(ornament);
  const top = rest
    .clone()
    .add(new THREE.Vector3(0, charm === "loop" ? 0.083 : 0.079, 0));
  const material = new THREE.MeshStandardMaterial({
    color: finish.color,
    metalness: finish.metalness,
    roughness: finish.roughness,
  });
  const mountNormal = reflect(anchor.normal).normalize();
  const down = new THREE.Vector3(0, -1, 0)
    .addScaledVector(mountNormal, mountNormal.y)
    .normalize();
  const center = e
    .clone()
    .addScaledVector(mountNormal, anchor.jumpRing.normalOffset)
    .addScaledVector(down, anchor.jumpRing.downOffset);
  const addRing = (center, across, along, rx, ry, name) => {
    const points = Array.from(
      { length: 40 },
      (_, j) =>
        new THREE.Vector3(
          rx * Math.cos((j / 40) * Math.PI * 2),
          ry * Math.sin((j / 40) * Math.PI * 2),
          0,
        ),
    );
    const ring = new THREE.Mesh(
      new THREE.TubeGeometry(
        new THREE.CatmullRomCurve3(points, true),
        64,
        anchor.wireRadius,
        6,
        true,
      ),
      material,
    );
    ring.quaternion.setFromRotationMatrix(
      new THREE.Matrix4().makeBasis(
        across,
        along,
        new THREE.Vector3().crossVectors(across, along).normalize(),
      ),
    );
    ring.position.copy(center).sub(e);
    ring.name = name;
    ring.castShadow = ring.receiveShadow = true;
    group.add(ring);
  };
  // The inner arc passes through the actual eyelet aperture; the outer arc clears its rim.
  addRing(
    center,
    mountNormal,
    down,
    ...anchor.jumpRing.radii,
    "outer_eyelet_jump_ring",
  );
  const points = [
    center.clone().addScaledVector(down, anchor.jumpRing.radii[1]),
    reflect(anchor.path[2]).add(
      new THREE.Vector3(-anchor.chainClearance * sign, 0, 0),
    ),
    top,
  ];
  for (let i = 0; i < points.length - 1; i++) {
    const a = points[i],
      b = points[i + 1],
      along = b.clone().sub(a).normalize();
    const across = (i % 2 === 0 ? x : normal)
      .clone()
      .addScaledVector(along, -(i % 2 === 0 ? x : normal).dot(along))
      .normalize();
    addRing(
      a.clone().add(b).multiplyScalar(0.5),
      across,
      along,
      anchor.linkHalfWidth,
      a.distanceTo(b) / 2 + 0.004,
      "short_chain_link",
    );
  }
  group.userData = {
    attachmentType: "eyelet",
    anchor: e.toArray(),
    pendant: rest.toArray(),
  };
  return group;
}
function releaseGroup(group) {
  group.traverse((o) => {
    if (o.isMesh)
      for (const m of Array.isArray(o.material) ? o.material : [o.material]) {
        for (const t of m.userData.ownedTextures || []) t.dispose();
        m.userData.ownedTextures = [];
      }
  });
  disposeObject(group);
}

function fittedLabel(patch, mirrored, map) {
  const positions = [],
    uvs = [],
    indices = [],
    nx = patch.segmentsX,
    ny = patch.segmentsY;
  for (let j = 0; j <= ny; j++)
    for (let i = 0; i <= nx; i++) {
      const at = j * (nx + 1) + i,
        p = patch.points[at],
        n = patch.normals[at];
      positions.push(
        (p[0] + n[0] * 0.0012) * (mirrored ? -1 : 1),
        p[1] + n[1] * 0.0012,
        p[2] + n[2] * 0.0012,
      );
      // Mirror the anatomy, then reverse U: both wordmarks read the same way.
      uvs.push(mirrored ? 1 - i / nx : i / nx, j / ny);
    }
  for (let j = 0; j < ny; j++)
    for (let i = 0; i < nx; i++) {
      const a = j * (nx + 1) + i,
        b = a + 1,
        c = a + nx + 1,
        d = c + 1;
      indices.push(...(mirrored ? [a, c, b, b, c, d] : [a, b, c, b, d, c]));
    }
  const geometry = new THREE.BufferGeometry();
  geometry.setAttribute(
    "position",
    new THREE.Float32BufferAttribute(positions, 3),
  );
  geometry.setAttribute("uv", new THREE.Float32BufferAttribute(uvs, 2));
  geometry.setIndex(indices);
  geometry.computeVertexNormals();
  const mesh = new THREE.Mesh(
    geometry,
    new THREE.MeshStandardMaterial({
      map,
      transparent: true,
      alphaTest: 0.02,
      depthWrite: false,
      polygonOffset: true,
      polygonOffsetFactor: -1,
      polygonOffsetUnits: -1,
      color: 0xffffff,
      roughness: 0.95,
      metalness: 0,
      side: THREE.FrontSide,
    }),
  );
  mesh.name = "veltra_fitted_tongue_label";
  mesh.castShadow = false;
  mesh.receiveShadow = true;
  return mesh;
}

export async function createAttachmentLayer(pair, template) {
  if (!template.attachments) return null;
  const [mapping, symbol, logo] = await Promise.all([
    fetch(template.attachments.mapping).then((r) => {
      if (!r.ok) throw Error("Attachment mapping unavailable.");
      return r.json();
    }),
    template.attachments.symbolGeometry && fetch(template.attachments.symbolGeometry).then((r) => {
      if (!r.ok) throw Error("Official symbol geometry unavailable.");
      return r.json();
    }),
    new Promise((resolve, reject) => {
      const img = new Image();
      img.onload = () => resolve(img);
      img.onerror = () =>
        reject(Error("The official VELTRA artwork could not load."));
      img.src = asset("assets/brand/veltra-logo.png");
    }),
  ]);
  if (
    mapping.templateId !== template.id ||
    mapping.configurationVersion !== template.configurationVersion ||
    mapping.assetVersion !== template.attachments.version
  )
    throw Error("This model needs a compatible prepared attachment mapping.");
  let currentKey = null,
    currentGroups = [];
  const maps = new Map();
  return {
    mapping,
    prepare(config) {
      const errors = validateAccessories(config);
      if (errors.length) throw Error(errors.join(" "));
      const a = accessoryConfig(config),
        key = JSON.stringify(a);
      if (key === currentKey) return null;
      const style = accessoryChoice("logo", a.tongueLogoId, template.id).key,
        treatment = accessoryChoice("label", a.labelTreatmentId, template.id).key,
        charm = accessoryChoice("charm", a.charmDesignId, template.id)?.key,
        finish = accessoryChoice("metal", a.charmFinishId, template.id);
      let map;
      if (style !== "original") {
        const k = style + "-" + treatment;
        if (!maps.has(k)) maps.set(k, labelTexture(logo, style, treatment));
        map = maps.get(k);
      }
      const groups = Object.entries(pair.feet).map(([foot, parent]) => {
        const group = new THREE.Group();
        group.name = foot + "_veltra_attachments";
        if (map) {
          const label = fittedLabel(
            mapping.patches[style],
            foot === "left",
            map,
          );
          label.userData = { componentId: 1301, foot };
          group.add(label);
        }
        if (charm && charm !== "none") {
          const ornament =
              charm === "bar"
                ? createCharm(charm, finish, symbol, logo)
                : hangingCharm(
                    charm,
                    finish,
                    symbol,
                    logo,
                    mapping.eyelet,
                    foot === "left",
                  ),
            p = mapping.charm.point,
            n = mapping.charm.normal;
          const normal = new THREE.Vector3(
            n[0] * (foot === "left" ? -1 : 1),
            n[1],
            n[2],
          ).normalize();
          const x = new THREE.Vector3(1, 0, 0)
              .addScaledVector(normal, -normal.x)
              .normalize(),
            y = new THREE.Vector3().crossVectors(normal, x);
          if (charm === "bar") {
            ornament.quaternion.setFromRotationMatrix(
              new THREE.Matrix4().makeBasis(x, y, normal),
            );
            ornament.position
              .set(p[0] * (foot === "left" ? -1 : 1), p[1], p[2])
              .addScaledVector(normal, 0.015);
            ornament.userData.attachmentType = "lace";
          }
          ornament.traverse((o) => {
            if (o.isMesh) o.userData = { componentId: 1302, foot };
          });
          group.add(ornament);
        }
        return { foot, parent, group };
      });
      return { key, groups };
    },
    commit(plan) {
      if (!plan) return;
      currentGroups.forEach(({ parent, group }) => {
        parent.remove(group);
        releaseGroup(group);
      });
      currentGroups = plan.groups;
      currentKey = plan.key;
      currentGroups.forEach(({ parent, group }) => parent.add(group));
      pair.group.updateMatrixWorld(true);
    },
    discard(plan) {
      plan?.groups.forEach(({ group }) => releaseGroup(group));
    },
    inspect() {
      return currentGroups.map(({ foot, group }) => ({
        foot,
        children: group.children.map((c) => c.name),
        charmPosition: group.children
          .find((c) => c.name.startsWith("veltra_charm_"))
          ?.position.toArray(),
        attachment: group.children.find((c) =>
          c.name.startsWith("veltra_charm_"),
        )?.userData,
        logoTransparent: group.children.find(
          (c) => c.name === "veltra_fitted_tongue_label",
        )?.material.transparent,
        charmGeometry: (() => {
          const types = [];
          group.traverse((o) => {
            if (o.isMesh && o.userData.componentId === 1302)
              types.push(o.geometry.type);
          });
          return types;
        })(),
        labelUV: group.children
          .find((c) => c.name === "veltra_fitted_tongue_label")
          ?.geometry.getAttribute("uv")
          .getX(0),
        meshes: (() => {
          let n = 0;
          group.traverse((o) => {
            if (o.isMesh) n++;
          });
          return n;
        })(),
      }));
    },
    pickMeshes() {
      const result = [];
      currentGroups.forEach(({ group }) =>
        group.traverse((o) => {
          if (o.isMesh) result.push(o);
        }),
      );
      return result;
    },
    dispose() {
      currentGroups.forEach(({ parent, group }) => {
        parent.remove(group);
        releaseGroup(group);
      });
      currentGroups = [];
      maps.forEach((t) => t.dispose());
    },
  };
}
