import runpy,bpy,os,math,json
from mathutils import Vector
runpy.run_path('tools/analyze_regions.py')
palette=[(0.75,0.04,0.04,1),(0.04,0.25,0.8,1),(0.9,0.6,0.02,1),(0.02,0.65,0.14,1),(0.6,0.03,0.7,1),(0.02,0.65,0.7,1),(0.85,0.2,0.02,1),(0.02,0.02,0.02,1)]
keys={'right_shoe':[111,95,7235,3,6854,131,145,7762],'upper_details_laces_right':[967,3674,3214,2380,2588,2808,2188]}
for obj in [o for o in bpy.data.objects if o.type=='MESH']:
    mesh=obj.data;parent=list(range(len(mesh.vertices)))
    def find(a):
        while parent[a]!=a:parent[a]=parent[parent[a]];a=parent[a]
        return a
    for e in mesh.edges:
        a,b=map(find,e.vertices)
        if a!=b:parent[b]=a
    old=mesh.materials[0];mesh.materials.clear()
    for i,color in enumerate(palette):
        mat=old.copy();mat.name=obj.name+'_region_'+str(i);p=next(n for n in mat.node_tree.nodes if n.type=='BSDF_PRINCIPLED')
        for link in list(mat.node_tree.links):
            if link.to_socket==p.inputs['Base Color']:mat.node_tree.links.remove(link)
        p.inputs['Base Color'].default_value=color;mesh.materials.append(mat)
    for p in mesh.polygons:
        key=find(p.vertices[0]);p.material_index=keys.get(obj.name,[]).index(key) if key in keys.get(obj.name,[]) else 7
scene=bpy.context.scene;scene.render.engine='CYCLES';scene.cycles.samples=12;scene.cycles.use_denoising=True;scene.render.resolution_x=1000;scene.render.resolution_y=750;scene.render.resolution_percentage=100;scene.world.color=(.5,.5,.5)
for location,power,size in [((3,-4,5),600,5),((-4,2,4),500,4)]:
    bpy.ops.object.light_add(type='AREA',location=location);o=bpy.context.object;o.data.energy=power;o.data.size=size;o.rotation_euler=(Vector((0,0,.5))-o.location).to_track_quat('-Z','Y').to_euler()
for name,location in [('outer',(-4,-3,2.5)),('inner',(4,-3,2.5)),('top',(0,-.1,6))]:
    bpy.ops.object.camera_add(location=location);o=bpy.context.object;o.rotation_euler=(Vector((0,0,.5))-o.location).to_track_quat('-Z','Y').to_euler();o.data.type='ORTHO';o.data.ortho_scale=3.8;scene.camera=o;scene.render.filepath=os.path.join(os.getcwd(),'assets/models/diagnostic-'+name+'.png');bpy.ops.render.render(write_still=True)
