// Prepare the right foot from Vinish.dev's CC BY 4.0 Slip-On Shoe.
// Usage: node tools/prepare-slip-on.cjs path/to/slip-on-shoe.glb
const fs = require('node:fs');
const input = process.argv[2];
if (!input) throw new Error('Provide the original Slip-On Shoe GLB.');

const glb = fs.readFileSync(input);
if (glb.toString('ascii', 0, 4) !== 'glTF' || glb.readUInt32LE(4) !== 2) {
    throw new Error('Expected a glTF 2.0 binary model.');
}
const jsonEnd = 20 + glb.readUInt32LE(12);
const document = JSON.parse(glb.subarray(20, jsonEnd));
if (document.asset.extras?.title !== 'Slip-On Shoe' || document.asset.extras?.author !== 'vinish.dev') {
    throw new Error('Expected the Vinish.dev Slip-On Shoe source.');
}
const source = document.nodes.find(node => node.name === 'Right_Shoe');
if (!source) throw new Error('The source model has no right shoe.');
const parts = [
    ['Canvas_Mustard', 'slip_on_canvas', 'Canvas upper', true, 'side', '#b88926'],
    ['Suede_Brown', 'slip_on_suede', 'Suede toe and heel', true, 'side', '#654328'],
    ['Elastic', 'slip_on_elastic', 'Elastic inserts', true, 'top', '#563b2f'],
    ['Binding_Brown', 'slip_on_binding', 'Edge binding', false, 'top', '#4a2c1c'],
    ['Thread', 'slip_on_thread', 'Stitching', false, 'side', '#d9d1bd'],
    ['Lining_White', 'slip_on_lining', 'Collar lining', true, 'top', '#eeeae0'],
    ['Insole', 'slip_on_insole', 'Insole', false, 'top', '#c6ae8d'],
    ['Rubber_White', 'slip_on_sidewall', 'Rubber sidewall', false, 'side', '#eee9df'],
    ['Gum_Tread', 'slip_on_tread', 'Outsole tread', false, 'bottom', '#9c6a3d'],
];
const primitives = document.meshes[source.mesh].primitives;
if (primitives.length !== parts.length) throw new Error('The source material layout has changed.');
const meshes = parts.map(([material, name]) => {
    const matches = primitives.filter(primitive => document.materials[primitive.material]?.name === material);
    if (matches.length !== 1) throw new Error(`Expected one material region named ${material}.`);
    return { name, primitives: matches };
});

document.meshes = meshes;
// Work at the same approximate length as the existing studio shoes. The
// studio mirrors this centered right foot to build its matching left foot.
document.nodes = meshes.map(({name}, mesh) => ({ name, mesh, scale: [10, 10, 10] }));
document.scenes = [{nodes: meshes.map((_, index) => index)}];
document.scene = 0;
document.asset.extras.modifications = 'Split the right shoe into named material regions and normalized its scale for VELTRA.';

const json = Buffer.from(JSON.stringify(document));
const padded = Buffer.concat([json, Buffer.alloc((4-json.length%4)%4, 32)]);
const binary = glb.subarray(jsonEnd);
const header = Buffer.from(glb.subarray(0, 20));
header.writeUInt32LE(header.length+padded.length+binary.length, 8);
header.writeUInt32LE(padded.length, 12);
fs.writeFileSync('assets/models/veltra-slip-on-v1.glb', Buffer.concat([header,padded,binary]));

const catalogPath = 'assets/models/studio-catalog.json';
const catalog = JSON.parse(fs.readFileSync(catalogPath, 'utf8'));
const components = parts.map(([material, mesh, name, fabric, view, originalHex], index) => ({
    id: 2301+index, name, mesh, fabric, view, originalHex, defaultColorOffset: 100,
    triangles: document.accessors[meshes[index].primitives[0].indices].count/3,
    ...(material === 'Suede_Brown' ? {description: 'The toe and heel share the same suede color and finish.'} : {}),
}));
const template = {
    id: 103, slug: 'veltra-slip-on', name: 'Canvas Slip-On', configurationVersion: 2,
    enabled: true, category: 'Customizable Slip-On',
    description: 'A canvas slip-on with suede accents, elastic inserts and a rubber sole.',
    model: 'assets/models/veltra-slip-on-v1.glb', preview: 'assets/models/veltra-slip-on-pair-preview.webp',
    basePriceCentavos: 240000, maxQuantity: 5, replaceBaseColor: true, requiresStock: true,
    presentationVersion: 'slip-on-v1',
    presentation: {defaultView: [-1.7, 1.25, 2.3], canonicalPreviews: true},
    credit: {title: 'Slip-On Shoe', author: 'vinish.dev', source: 'https://vinish.dev/free-3d-models/shoes', license: 'CC BY 4.0', licenseUrl: 'https://creativecommons.org/licenses/by/4.0/'},
    sizes: Array.from({length: 10}, (_, index) => ({value: 36+index, enabled: index<9})),
    components,
};
const index = catalog.templates.findIndex(row => row.id === template.id);
if (index === -1) catalog.templates.push(template);
else if (catalog.templates[index].slug === template.slug) {
    catalog.templates[index] = { ...catalog.templates[index], ...template };
}
else throw new Error('Template ID 103 is already in use.');
fs.writeFileSync(catalogPath, JSON.stringify(catalog, null, 2)+'\n');
