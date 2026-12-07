import * as THREE from "../../vendor/three/build/three.module.js";
import { asset } from "./data.js";
import { SURFACE_VERSION, resolvePatternTone } from "./appearance.js";
export const surfaceAssets = {
  base: asset("assets/materials/surface-v2/construction-base.png"),
  normal: asset("assets/materials/surface-v2/construction-normal.png"),
  wovenNormal: asset("assets/materials/surface-v2/woven-normal-tile.png"),
  wovenColor: asset("assets/materials/surface-v2/woven-color-tile.png"),
  grainNormal: asset("assets/materials/surface-v2/grain-normal-tile.png"),
  grainColor: asset("assets/materials/surface-v2/grain-color-tile.png"),
};
// Untextured models keep their own construction. Surface upgrades add only
// repeatable weave/grain detail, without borrowing Court's stitched atlas.
const neutralNormal = new THREE.DataTexture(new Uint8Array([128, 128, 255, 255]), 1, 1);
neutralNormal.needsUpdate = true;
export function prepareSurfaceMaterial(source) {
  const m = new THREE.MeshPhysicalMaterial();
  if (source.isMeshPhysicalMaterial) m.copy(source);
  else THREE.MeshStandardMaterial.prototype.copy.call(m, source);
  m.defines = { STANDARD: "", PHYSICAL: "" };
  const uniforms = {
    sfDetailNormal: { value: source.normalMap },
    sfDetailColor: { value: source.map },
    sfSurface: { value: 0 },
    sfMatte: { value: 0 },
    sfNeutralBase: { value: 0 },
    sfDetailStrength: { value: 0 },
    sfRepeat: { value: 64 },
    sfPattern: { value: 0 },
    sfPatternScale: { value: 88 },
    sfProjection: { value: 0 },
    sfPatternOpacity: { value: .94 },
    sfInk: { value: new THREE.Color("#202020") },
  };
  m.userData.surfaceUniforms = uniforms;
  m.onBeforeCompile = (shader) => {
    Object.assign(shader.uniforms, uniforms);
    shader.vertexShader = shader.vertexShader
      .replace("#include <common>", "#include <common>\nvarying vec2 sfUv;varying vec3 sfPoint,sfGeometryNormal;attribute vec3 surfacePosition;")
      .replace("#include <begin_vertex>", "#include <begin_vertex>\nsfUv=uv;sfPoint=surfacePosition;sfGeometryNormal=normal;");
    shader.fragmentShader = shader.fragmentShader.replace(
      "#include <common>",
      `#include <common>
   varying vec2 sfUv;varying vec3 sfPoint,sfGeometryNormal;uniform sampler2D sfDetailNormal;uniform sampler2D sfDetailColor;
   uniform float sfSurface,sfDetailStrength,sfRepeat,sfPattern,sfPatternScale,sfMatte,sfNeutralBase,sfProjection,sfPatternOpacity;uniform vec3 sfInk;
   vec3 sfWeights(){vec3 w=pow(abs(normalize(sfGeometryNormal)),vec3(8.));return w/max(dot(w,vec3(1.)),.0001);}
   vec3 sfSample(sampler2D tex,float repeatScale){
    if(sfProjection<.5)return texture2D(tex,sfUv*repeatScale).rgb;
    vec3 w=sfWeights();return texture2D(tex,sfPoint.zy*repeatScale).rgb*w.x+texture2D(tex,sfPoint.xz*repeatScale).rgb*w.y+texture2D(tex,sfPoint.xy*repeatScale).rgb*w.z;
   }
   float sfPatternAt(vec2 uv){vec2 p=uv*sfPatternScale;
    if(sfPattern<1.5){float wave=sin(p.x*6.2831853);float aa=max(fwidth(wave),.005);return smoothstep(.91-aa,.91+aa,wave);}
    float wave=sin(p.x*3.14159265)*sin(p.y*3.14159265);float aa=max(fwidth(wave),.005);return smoothstep(-aa,aa,wave);
   }
   float sfRoughDiffuse(vec3 n,vec3 l,vec3 v){
    float nl=clamp(dot(n,l),.001,1.),nv=clamp(dot(n,v),.001,1.);
    float sl=sqrt(max(0.,1.-nl*nl)),sv=sqrt(max(0.,1.-nv*nv));
    float azimuth=max(0.,(dot(l,v)-nl*nv)/max(sl*sv,.001));
    float response=.785+.331*azimuth*max(sl,sv)*min(sl/nl,sv/nv);
    return mix(1.,min(response,1.4),sfMatte);
   }`,
    );
    shader.fragmentShader = shader.fragmentShader.replace(
      "#include <map_fragment>",
      `${THREE.ShaderChunk.map_fragment.replace("diffuseColor *= sampledDiffuseColor;", "if(sfNeutralBase>.5)sampledDiffuseColor.rgb=vec3(dot(sampledDiffuseColor.rgb,vec3(.2126,.7152,.0722)));\ndiffuseColor *= sampledDiffuseColor;")}
   #ifndef USE_MAP
   vec4 sampledDiffuseColor=vec4(1.);
   #endif
   if(sfSurface>.5){vec3 detail=sfSample(sfDetailColor,sfRepeat);diffuseColor.rgb*=mix(vec3(1.),detail,.18);}
   if(sfPattern>.5){float mask=sfPatternAt(sfUv);
    if(sfProjection>.5)mask=dot(vec3(sfPatternAt(sfPoint.zy),sfPatternAt(sfPoint.xz),sfPatternAt(sfPoint.xy)),sfWeights());
    float construction=clamp(.65+.35*dot(sampledDiffuseColor.rgb,vec3(.2126,.7152,.0722)),.65,1.);
    diffuseColor.rgb=mix(diffuseColor.rgb,sfInk*construction,mask*sfPatternOpacity);
   }`,
    );
    shader.fragmentShader = shader.fragmentShader.replace(
      "#include <lights_physical_pars_fragment>",
      THREE.ShaderChunk.lights_physical_pars_fragment.replace(
        "irradiance * BRDF_Lambert( material.diffuseContribution )",
        "irradiance * BRDF_Lambert( material.diffuseContribution ) * sfRoughDiffuse( geometryNormal, directLight.direction, geometryViewDir )",
      ),
    );
    shader.fragmentShader = shader.fragmentShader.replace(
      "#include <normal_fragment_maps>",
      THREE.ShaderChunk.normal_fragment_maps.replace(
        "mapN.xy *= normalScale;",
        `if(sfSurface>.5){vec3 detail=sfSample(sfDetailNormal,sfRepeat)*2.-1.;mapN.xy+=detail.xy*sfDetailStrength;mapN=normalize(mapN);}\nmapN.xy *= normalScale;`,
      ),
    );
  };
  m.customProgramCacheKey = () => SURFACE_VERSION;
  return m;
}
export function snapshotSurface(material) {
  return {
    color: material.color.clone(),
    map: material.map,
    normalMap: material.normalMap,
    normalScale: material.normalScale.clone(),
    normalMapType: material.normalMapType,
    roughness: material.roughness,
    roughnessMap: material.roughnessMap,
    metalness: material.metalness,
    metalnessMap: material.metalnessMap,
    envMapIntensity: material.envMapIntensity,
    specularIntensity: material.specularIntensity,
    specularColor: material.specularColor.clone(),
    ior: material.ior,
  };
}
export async function composeSurface({
  base,
  finish,
  pattern,
  color,
  toneMode = "auto",
  preserveBaseColor = true,
  toneBaseHex,
  surfaceSettings,
  materialProfile,
  texture,
}) {
  if (surfaceSettings) {
    finish = {...finish, roughness:surfaceSettings.finishRoughness?.[finish.mode] ?? finish.roughness,
      detailRepeat:surfaceSettings.detailRepeat?.[finish.mode] ?? finish.detailRepeat,
      detailStrength:surfaceSettings.detailStrength?.[finish.mode] ?? finish.detailStrength};
    pattern = {...pattern, density:surfaceSettings.patternDensity?.[pattern.key] ?? pattern.density,
      opacity:surfaceSettings.patternOpacity?.[pattern.key] ?? .94};
  }
  const custom = finish.mode === "woven" || finish.mode === "grain";
  let map = base.map,
    normal = base.normalMap,
    detailNormal = base.normalMap,
    detailColor = base.map;
  if (custom) {
    [map, normal, detailNormal, detailColor] = await Promise.all([
      base.map ? texture(finish.base, true) : null,
      base.normalMap ? texture(finish.normal, false) : neutralNormal,
      texture(finish.detailNormal, false, true),
      texture(finish.detailColor, true, true),
    ]);
  }
  return {
    base,
    finish,
    pattern,
    color,
    toneMode,
    preserveBaseColor,
    physicalProjection: surfaceSettings?.projection === "triplanar",
    materialProfile: preserveBaseColor === false || finish.mode !== "original" ? materialProfile : null,
    resolvedTone: resolvePatternTone(toneBaseHex || color.hex, toneMode),
    map,
    normal,
    detailNormal,
    detailColor,
    custom,
  };
}
export function applySurface(material, s) {
  const { base, finish, pattern, color, custom } = s;
  if (s.preserveBaseColor !== false) material.color.copy(base.color).multiply(new THREE.Color(color.hex));
  else material.color.set(color.hex);
  material.map = s.map;
  material.normalMap = s.normal;
  material.normalScale.copy(base.normalScale);
  material.normalMapType = base.normalMapType;
  material.roughness = base.roughness;
  material.roughnessMap = base.roughnessMap;
  material.metalness = base.metalness;
  material.metalnessMap = base.metalnessMap;
  material.envMapIntensity = base.envMapIntensity;
  material.specularIntensity = base.specularIntensity;
  material.specularColor.copy(base.specularColor);
  material.ior = base.ior;
  material.sheen = 0;
  material.clearcoat = 0;
  // Street's source overlays carry metallic, glossy factory factors. Palette
  // colors use the physical part's response instead; Original remains exact.
  if (s.materialProfile) {
    material.roughness = s.materialProfile.roughness;
    material.metalness = s.materialProfile.metalness;
  }
  if (finish.mode === "matte") {
    material.roughness = finish.roughness;
    material.roughnessMap = null;
    material.specularIntensity = Math.min(
      base.specularIntensity,
      finish.specularLimit,
    );
    material.envMapIntensity = base.envMapIntensity * finish.environmentScale;
    material.normalScale.multiplyScalar(finish.normalScale);
  }
  if (custom) {
    material.roughness = finish.roughness;
    material.roughnessMap = null;
    material.specularIntensity = finish.specularIntensity;
    material.sheen = finish.sheen;
    material.sheenColor.copy(material.color);
    material.sheenRoughness = 0.95;
  }
  const u = material.userData.surfaceUniforms;
  u.sfDetailNormal.value = s.detailNormal;
  u.sfDetailColor.value = s.detailColor;
  u.sfSurface.value = custom ? 1 : 0;
  u.sfMatte.value = finish.mode === "matte" ? 1 : 0;
  // An explicit white selection must also neutralize a colored source texture.
  u.sfNeutralBase.value = s.preserveBaseColor === false || color.hex.toLowerCase() !== "#ffffff" ? 1 : 0;
  u.sfDetailStrength.value = finish.detailStrength || 0;
  u.sfRepeat.value = finish.detailRepeat || 1;
  u.sfPattern.value =
    pattern.key === "solid" ? 0 : pattern.key === "pinstripe" ? 1 : 2;
  u.sfPatternScale.value = pattern.density || 88;
  u.sfProjection.value = s.physicalProjection ? 1 : 0;
  u.sfPatternOpacity.value = pattern.opacity ?? .94;
  u.sfInk.value.set(s.resolvedTone === "light" ? "#f3f1eb" : "#202020");
  material.userData.appearance = {
    version: SURFACE_VERSION,
    finish: finish.mode,
    pattern: pattern.key,
    toneMode: s.toneMode,
    resolvedTone: s.resolvedTone,
  };
  material.needsUpdate = true;
}
export function studioEnvironment(renderer) {
  const faces = Array.from({ length: 6 }, (_, i) => {
    const c = document.createElement("canvas");
    c.width = c.height = 128;
    const x = c.getContext("2d");
    x.fillStyle = i === 2 ? "#b9b9b9" : "#484848";
    x.fillRect(0, 0, 128, 128);
    if (i !== 3) {
      x.fillStyle = "#ffffff";
      x.fillRect(i % 2 ? 70 : 10, 10, 28, 108);
    }
    return c;
  });
  const cube = new THREE.CubeTexture(faces);
  cube.colorSpace = THREE.SRGBColorSpace;
  cube.needsUpdate = true;
  const generator = new THREE.PMREMGenerator(renderer),
    target = generator.fromCubemap(cube);
  generator.dispose();
  cube.dispose();
  return target;
}
