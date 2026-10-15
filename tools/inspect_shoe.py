import bpy, json, collections, os
from mathutils import Vector
report = {'source': bpy.data.filepath, 'blender_version': bpy.app.version_string, 'objects': [], 'materials': [], 'images': [], 'actions': []}
for o in bpy.data.objects:
    record={'name':o.name,'type':o.type,'dimensions':list(o.dimensions),'location':list(o.location),'rotation':list(o.rotation_euler),'scale':list(o.scale),'parent':o.parent.name if o.parent else None}
    if o.type=='MESH':
        record.update(vertices=len(o.data.vertices),polygons=len(o.data.polygons),uv_layers=list(o.data.uv_layers.keys()),materials=[s.material.name if s.material else None for s in o.material_slots],slot_polygon_counts=dict(collections.Counter(p.material_index for p in o.data.polygons)),modifiers=[{'name':m.name,'type':m.type,'enabled':m.show_viewport} for m in o.modifiers],bounds_world=[list(o.matrix_world @ Vector(c)) for c in o.bound_box])
    report['objects'].append(record)
for m in bpy.data.materials:
    nodes=[]
    if m.use_nodes:
        for n in m.node_tree.nodes:
            d={'name':n.name,'type':n.type}
            if n.type=='BSDF_PRINCIPLED':
                d['inputs']={s.name:list(s.default_value) if hasattr(s.default_value,'__len__') else s.default_value for s in n.inputs if s.name in ['Base Color','Metallic','Roughness','Alpha']}
            if n.type=='TEX_IMAGE':d['image']=n.image.name if n.image else None
            nodes.append(d)
    report['materials'].append({'name':m.name,'nodes':nodes})
for i in bpy.data.images:report['images'].append({'name':i.name,'path':i.filepath,'packed':bool(i.packed_file),'size':list(i.size),'has_data':i.has_data})
for a in bpy.data.actions:report['actions'].append({'name':a.name,'range':list(a.frame_range)})
path=os.path.join(os.getcwd(),'assets','models','shoe-inspection.json')
with open(path,'w',encoding='utf-8') as f:json.dump(report,f,indent=2)
print('ASSET_REPORT='+json.dumps(report))
