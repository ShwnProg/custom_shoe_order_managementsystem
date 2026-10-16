const test = require("node:test"),
  assert = require("node:assert/strict"),
  fs = require("node:fs"),
  path = require("node:path"),
  { pathToFileURL } = require("node:url");
const file = (p) => pathToFileURL(path.resolve(p)).href;
async function preparedSource() {
  const THREE = await import(file("src/vendor/three/build/three.module.js"));
  const bytes = fs.readFileSync("assets/models/white-court-v2.glb"),
    jsonSize = bytes.readUInt32LE(12),
    g = JSON.parse(bytes.toString("utf8", 20, 20 + jsonSize)),
    binOffset = 28 + jsonSize;
  const types = {
      5126: ["readFloatLE", Float32Array, 4],
      5125: ["readUInt32LE", Uint32Array, 4],
      5123: ["readUInt16LE", Uint16Array, 2],
      5121: ["readUInt8", Uint8Array, 1],
    },
    sizes = { SCALAR: 1, VEC2: 2, VEC3: 3, VEC4: 4 };
  function attribute(id) {
    const a = g.accessors[id],
      v = g.bufferViews[a.bufferView],
      [read, Type, width] = types[a.componentType],
      n = sizes[a.type],
      array = new Type(a.count * n),
      offset = binOffset + (v.byteOffset || 0) + (a.byteOffset || 0);
    for (let i = 0; i < a.count; i++)
      for (let k = 0; k < n; k++)
        array[i * n + k] = bytes[read](
          offset + i * (v.byteStride || n * width) + k * width,
        );
    return new THREE.BufferAttribute(array, n, !!a.normalized);
  }
  const nodes = g.nodes.map((n) => {
    let o;
    if (n.mesh !== undefined) {
      const p = g.meshes[n.mesh].primitives[0],
        geometry = new THREE.BufferGeometry();
      for (const [name, index] of Object.entries(p.attributes))
        geometry.setAttribute(
          {
            POSITION: "position",
            NORMAL: "normal",
            TEXCOORD_0: "uv",
            TANGENT: "tangent",
          }[name],
          attribute(index),
        );
      geometry.setIndex(attribute(p.indices));
      o = new THREE.Mesh(
        geometry,
        new THREE.MeshStandardMaterial({
          side: g.materials[p.material]?.doubleSided
            ? THREE.DoubleSide
            : THREE.FrontSide,
        }),
      );
    } else o = new THREE.Group();
    o.name = n.name || "";
    if (n.matrix) o.applyMatrix4(new THREE.Matrix4().fromArray(n.matrix));
    else {
      if (n.translation) o.position.fromArray(n.translation);
      if (n.rotation) o.quaternion.fromArray(n.rotation);
      if (n.scale) o.scale.fromArray(n.scale);
    }
    return o;
  });
  g.nodes.forEach((n, i) =>
    (n.children || []).forEach((j) => nodes[i].add(nodes[j])),
  );
  const source = new THREE.Group();
  g.scenes[g.scene || 0].nodes.forEach((i) => source.add(nodes[i]));
  return { THREE, source };
}
test("pair mirrors the real mapped geometry with corrected winding, normals, UVs and positive world transforms", async () => {
  const { THREE, source } = await preparedSource(),
    { template } = await import(file("src/js/studio/data.js")),
    { createShoePair } = await import(file("src/js/studio/pair.js")),
    pair = createShoePair(source, template.components);
  assert.equal(pair.pickMeshes.length, 22);
  assert.equal(pair.components.size, 11);
  const materials = new Set();
  let triangles = 0;
  for (const c of template.components) {
    const { right, left, material } = pair.components.get(c.id);
    assert.equal(right.material, left.material);
    materials.add(material.uuid);
    assert.equal(right.userData.componentId, c.id);
    assert.equal(left.userData.componentId, c.id);
    assert.equal(right.userData.foot, "right");
    assert.equal(left.userData.foot, "left");
    assert(
      right.castShadow &&
        left.castShadow &&
        right.receiveShadow &&
        left.receiveShadow,
    );
    assert(
      right.matrixWorld.determinant() > 0 && left.matrixWorld.determinant() > 0,
    );
    assert.equal(material.side, THREE.DoubleSide);
    const rg = right.geometry,
      lg = left.geometry,
      rp = rg.attributes.position,
      lp = lg.attributes.position,
      rn = rg.attributes.normal,
      ln = lg.attributes.normal;
    assert.notEqual(rg.uuid, lg.uuid);
    for (let i = 0; i < rp.count; i++) {
      assert(Math.abs(rp.getX(i) + lp.getX(i)) < 1e-6);
      assert.equal(rp.getY(i), lp.getY(i));
      assert.equal(rp.getZ(i), lp.getZ(i));
      assert(Math.abs(rn.getX(i) + ln.getX(i)) < 1e-6);
      assert(Math.abs(rn.getY(i) - ln.getY(i)) < 1e-6);
      assert(Math.abs(rn.getZ(i) - ln.getZ(i)) < 1e-6);
    }
    assert.deepEqual(lg.attributes.uv.array, rg.attributes.uv.array);
    for (let i = 0; i < rg.index.count; i += 3) {
      assert.equal(lg.index.getX(i), rg.index.getX(i));
      assert.equal(lg.index.getX(i + 1), rg.index.getX(i + 2));
      assert.equal(lg.index.getX(i + 2), rg.index.getX(i + 1));
    }
    triangles += rg.index.count / 3;
  }
  assert.equal(materials.size, 11);
  assert.equal(triangles, 84337);
  const rightBounds = new THREE.Box3().setFromObject(pair.feet.right),
    leftBounds = new THREE.Box3().setFromObject(pair.feet.left);
  assert(
    rightBounds.max.x < leftBounds.min.x,
    "feet cannot intersect across the separating X plane",
  );
  assert(
    Math.abs(rightBounds.min.y) < 1e-6 && Math.abs(leftBounds.min.y) < 1e-6,
    "both feet are grounded",
  );
  const stagger = rightBounds.min.z - leftBounds.min.z;
  assert(stagger > 0, "one foot sits slightly forward");
  assert(stagger < (rightBounds.max.z - rightBounds.min.z) * 0.2, "natural stagger");
  assert.equal(
    pair.feet.right.rotation.y,
    pair.feet.left.rotation.y,
    "feet are parallel",
  );
  // Corresponding lateral surfaces face outward, not both toward the same side.
  assert(
    pair.components
      .get(1201)
      .right.geometry.boundingBox.getCenter(new THREE.Vector3()).x < 0,
  );
  assert(
    pair.components
      .get(1201)
      .left.geometry.boundingBox.getCenter(new THREE.Vector3()).x > 0,
  );
  // Explicitly test culling independently of the source material's two-sided setting.
  for (const { material } of pair.components.values())
    material.side = THREE.FrontSide;
  // Raycast actual outward-facing triangles on both feet, with normal front-face culling.
  for (const foot of ["right", "left"]) {
    const mesh = pair.components.get(1201)[foot],
      g = mesh.geometry,
      p = g.attributes.position;
    let found = false;
    for (let i = 0; i < g.index.count && !found; i += 3) {
      const a = new THREE.Vector3()
          .fromBufferAttribute(p, g.index.getX(i))
          .applyMatrix4(mesh.matrixWorld),
        b = new THREE.Vector3()
          .fromBufferAttribute(p, g.index.getX(i + 1))
          .applyMatrix4(mesh.matrixWorld),
        c = new THREE.Vector3()
          .fromBufferAttribute(p, g.index.getX(i + 2))
          .applyMatrix4(mesh.matrixWorld),
        normal = new THREE.Vector3()
          .crossVectors(b.clone().sub(a), c.clone().sub(a))
          .normalize(),
        center = a.add(b).add(c).divideScalar(3),
        ray = new THREE.Raycaster(
          center.clone().addScaledVector(normal, 2),
          normal.clone().negate(),
        ),
        hit = ray.intersectObjects(pair.pickMeshes, false)[0];
      found =
        hit?.object.userData.foot === foot &&
        hit.object.userData.componentId === 1201;
    }
    assert(found, "outer panel can be picked on " + foot + " foot");
  }
});
test("non-indexed mirror retains vertex attributes and reverses tangent handedness", async () => {
  const THREE = await import(file("src/vendor/three/build/three.module.js")),
    { mirrorShoeGeometry } = await import(file("src/js/studio/pair.js"));
  const g = new THREE.BufferGeometry();
  g.setAttribute(
    "position",
    new THREE.Float32BufferAttribute([1, 0, 0, 2, 0, 0, 1, 1, 0], 3),
  );
  g.setAttribute(
    "normal",
    new THREE.Float32BufferAttribute([0, 0, 1, 0, 0, 1, 0, 0, 1], 3),
  );
  g.setAttribute("uv", new THREE.Float32BufferAttribute([0, 0, 1, 0, 0, 1], 2));
  g.setAttribute(
    "tangent",
    new THREE.Float32BufferAttribute([1, 0, 0, 1, 1, 0, 0, 1, 1, 0, 0, 1], 4),
  );
  const m = mirrorShoeGeometry(g);
  assert.deepEqual([...m.attributes.uv.array], [0, 0, 0, 1, 1, 0]);
  assert.equal(m.attributes.tangent.getW(0), -1);
  assert.equal(m.attributes.tangent.getX(0), -1);
  const a = new THREE.Vector3().fromBufferAttribute(m.attributes.position, 0),
    b = new THREE.Vector3().fromBufferAttribute(m.attributes.position, 1),
    c = new THREE.Vector3().fromBufferAttribute(m.attributes.position, 2);
  assert(new THREE.Vector3().crossVectors(b.sub(a), c.sub(a)).z > 0);
  assert.equal(g.attributes.position.getX(0), 1);
});
