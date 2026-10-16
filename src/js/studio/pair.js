import * as THREE from "../../vendor/three/build/three.module.js";

export const PAIR_DEFAULT_VIEW = [-1.2, 0.95, 2.3];

// Bake the opposite foot into geometry. Positive object transforms keep culling,
// shadows and normal-map handedness consistent without DoubleSide workarounds.
export function mirrorShoeGeometry(source) {
  const geometry = source.clone();
  geometry.applyMatrix4(new THREE.Matrix4().makeScale(-1, 1, 1));
  if (geometry.index) {
    const indices = geometry.index;
    for (let i = 0; i < indices.count; i += 3) {
      const b = indices.getX(i + 1);
      indices.setX(i + 1, indices.getX(i + 2));
      indices.setX(i + 2, b);
    }
    indices.needsUpdate = true;
  } else {
    // Each vertex attribute must follow its triangle, including UVs and normals.
    for (const attribute of Object.values(geometry.attributes)) {
      for (let i = 0; i < attribute.count; i += 3)
        for (let k = 0; k < attribute.itemSize; k++) {
          const b = attribute.getComponent(i + 1, k);
          attribute.setComponent(i + 1, k, attribute.getComponent(i + 2, k));
          attribute.setComponent(i + 2, k, b);
        }
      attribute.needsUpdate = true;
    }
  }
  const tangents = geometry.getAttribute("tangent");
  if (tangents) {
    for (let i = 0; i < tangents.count; i++)
      tangents.setW(i, -tangents.getW(i));
    tangents.needsUpdate = true;
  }
  // UVs stay attached to their source vertices: seams/patterns follow anatomy.
  // The inspected source atlas has no lettering or directional wordmarks.
  geometry.computeBoundingBox();
  geometry.computeBoundingSphere();
  return geometry;
}

export function createShoePair(source, components) {
  source.updateMatrixWorld(true);
  const sourceBounds = new THREE.Box3().setFromObject(source),
    size = sourceBounds.getSize(new THREE.Vector3()),
    center = sourceBounds.getCenter(new THREE.Vector3());
  const group = new THREE.Group();
  group.name = "soleform_matching_pair";
  const right = new THREE.Group(),
    left = new THREE.Group();
  right.name = "right_foot";
  left.name = "left_foot";
  group.add(right, left);
  const mapped = new Map(),
    pickMeshes = [];
  const localize = new THREE.Matrix4().makeTranslation(
    -center.x,
    -sourceBounds.min.y,
    -center.z,
  );
  for (const component of components) {
    const original = source.getObjectByName(component.mesh);
    if (!original?.isMesh || Array.isArray(original.material))
      throw Error("Missing prepared shoe component: " + component.mesh);
    const geometry = original.geometry
      .clone()
      .applyMatrix4(original.matrixWorld)
      .applyMatrix4(localize);
    const material = original.material.clone();
    const r = new THREE.Mesh(geometry, material),
      l = new THREE.Mesh(mirrorShoeGeometry(geometry), material);
    for (const [mesh, foot] of [
      [r, "right"],
      [l, "left"],
    ]) {
      mesh.name = foot + "_" + component.mesh;
      mesh.userData = { componentId: component.id, foot };
      mesh.castShadow = mesh.receiveShadow = true;
      pickMeshes.push(mesh);
    }
    right.add(r);
    left.add(l);
    mapped.set(component.id, { right: r, left: l, material });
  }
  // Parallel feet with a small natural fore/aft stagger; both soles stay grounded.
  right.rotation.y = 0;
  left.rotation.y = 0;
  group.updateMatrixWorld(true);
  const rb = new THREE.Box3().setFromObject(right),
    lb = new THREE.Box3().setFromObject(left),
    gap = size.x * 0.2;
  // Source right lateral panel is -X. Keep it outside the pair; mirrored left is +X.
  right.position.set(-gap / 2 - rb.max.x, -rb.min.y, size.z * 0.07);
  left.position.set(gap / 2 - lb.min.x, -lb.min.y, -size.z * 0.07);
  group.updateMatrixWorld(true);
  const bounds = new THREE.Box3().setFromObject(group),
    pairCenter = bounds.getCenter(new THREE.Vector3());
  group.position.set(-pairCenter.x, 0, -pairCenter.z);
  group.updateMatrixWorld(true);
  return {
    group,
    feet: { right, left },
    components: mapped,
    pickMeshes,
    sourceBounds,
  };
}
