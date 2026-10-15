import bpy, bmesh, json, os, math
from mathutils import Vector
root=os.getcwd()
# Source contains a pair; use the right shoe, retaining the corresponding half of the linked detail mesh.
source=['right_shoe','right_shoe_insole','upper/details/laces combined']
keep=[]
for name in source:
    obj=bpy.data.objects[name]
    mesh=obj.data.copy();mesh.transform(obj.matrix_world)
    if name=='upper/details/laces combined':
        bm=bmesh.new();bm.from_mesh(mesh)
        bmesh.ops.delete(bm,geom=[v for v in bm.verts if v.co.x>0],context='VERTS')
        bm.to_mesh(mesh);bm.free()
    out=bpy.data.objects.new('upper_details_laces_right' if '/' in name else name,mesh)
    bpy.context.collection.objects.link(out)
    # Explicit per-component material copies preserve the packed texture node networks.
    mat=obj.material_slots[0].material.copy();mat.name=out.name+'_surface';out.data.materials.clear();out.data.materials.append(mat)
    for p in out.data.polygons:p.material_index=0
    keep.append(out)
for obj in list(bpy.data.objects):
    if obj not in keep:bpy.data.objects.remove(obj,do_unlink=True)
for obj,name in zip(keep,['right_shoe','right_shoe_insole','upper_details_laces_right']):
    obj.name=name;obj.data.materials[0].name=name+'_surface'
# Normalize a single shoe to length 3, center horizontally, place its sole on the floor.
vertices=[v.co for o in keep for v in o.data.vertices]
lo=Vector([min(v[i] for v in vertices) for i in range(3)]);hi=Vector([max(v[i] for v in vertices) for i in range(3)])
scale=3.0/(hi-lo).y
center=Vector(((lo.x+hi.x)/2,(lo.y+hi.y)/2,lo.z))
for obj in keep:
    for v in obj.data.vertices:v.co=(v.co-center)*scale
    obj.data.update()
    obj.select_set(True)
bpy.context.view_layer.objects.active=keep[0]
bpy.ops.export_scene.gltf(filepath=os.path.join(root,'assets/models/white-court-v1.glb'),export_format='GLB',use_selection=True,export_animations=False,export_cameras=False,export_lights=False,export_yup=True,export_materials='EXPORT',export_normals=True,export_texcoords=True,export_image_format='AUTO')
mapping={'templateId':101,'slug':'white-court','configurationVersion':1,'model':'assets/models/white-court-v1.glb','source':'backup_one_white_shoe_v1.blend','sourceActions':[],'normalization':{'length':3,'blenderUp':'Z','gltfUp':'Y','realWorldSizeVerified':False},'components':[{'id':1101,'label':'Main body','sourceObject':'right_shoe','mesh':'right_shoe'},{'id':1102,'label':'Footbed & base','sourceObject':'right_shoe_insole','mesh':'right_shoe_insole'},{'id':1103,'label':'Overlays & laces (linked)','sourceObject':'upper/details/laces combined','preparation':'Kept vertices with world X <= 0; source contains disconnected left/right detail geometry.','mesh':'upper_details_laces_right'}],'exportedMeshes':[{'name':o.name,'vertices':len(o.data.vertices),'polygons':len(o.data.polygons),'material':o.data.materials[0].name,'uvLayers':list(o.data.uv_layers.keys())} for o in keep],'limitations':['Toe, heel, side panels and laces are not independently assigned surfaces in this export.','No animation clips exist in the supplied source.','Original base-color, normal and packed material textures are retained; finish controls adjust roughness rather than claiming a different textile.']}
with open(os.path.join(root,'assets/models/component-mapping.json'),'w',encoding='utf-8') as f:json.dump(mapping,f,indent=2)
# Actual model rendering for the template card; camera/lights/ground are added AFTER GLB export.
scene=bpy.context.scene;scene.render.engine='CYCLES';scene.cycles.samples=32;scene.cycles.use_denoising=True
scene.render.resolution_x=1000;scene.render.resolution_y=750;scene.render.resolution_percentage=100
scene.world.color=(0.3,0.3,0.3)
scene.view_settings.view_transform='AgX'
bpy.ops.mesh.primitive_plane_add(size=200,location=(0,0,-0.025));plane=bpy.context.object
m=bpy.data.materials.new('Preview backdrop');m.use_nodes=True;m.node_tree.nodes.get('Principled BSDF').inputs['Base Color'].default_value=(0.77,0.75,0.71,1);m.node_tree.nodes.get('Principled BSDF').inputs['Roughness'].default_value=1;plane.data.materials.append(m)
for location,power,size in [((2,-3,6),550,5),((-4,1,3),400,4),((1,4,5),600,3)]:
    bpy.ops.object.light_add(type='AREA',location=location);light=bpy.context.object;light.data.energy=power;light.data.shape='DISK';light.data.size=size;light.rotation_euler=(Vector((0,0,0.5))-light.location).to_track_quat('-Z','Y').to_euler()
bpy.ops.object.camera_add(location=(4.3,-4.4,3.0));camera=bpy.context.object;camera.rotation_euler=(Vector((0,0,0.48))-camera.location).to_track_quat('-Z','Y').to_euler();camera.data.type='ORTHO';camera.data.ortho_scale=4.2;scene.camera=camera
scene.render.filepath=os.path.join(root,'assets/models/white-court-preview.png');bpy.ops.render.render(write_still=True)
print('PREPARED_MODEL='+json.dumps(mapping))
