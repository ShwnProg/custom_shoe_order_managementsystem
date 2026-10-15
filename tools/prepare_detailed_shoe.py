import bpy,os,json,numpy as np
from mathutils import Vector
bpy.ops.object.select_all(action='SELECT');bpy.ops.object.delete(use_global=False)
bpy.ops.import_scene.gltf(filepath=os.path.join(os.getcwd(),'assets/models/white-court-v1.glb'))
# Verified by connected-surface reports and three diagnostic renders, not coordinate guesses.
regions=[(1201,'Outer side panel','outer_panel','right_shoe',[95],1101,'outer'),(1202,'Inner side panel','inner_panel','right_shoe',[111],1101,'inner'),(1203,'Vamp & tongue','vamp_tongue','right_shoe',[131],1101,'front'),(1204,'Heel panel','heel_panel','right_shoe',[6854],1101,'rear'),(1205,'Footbed','footbed','right_shoe',[145],1101,'top'),(1206,'Collar lining','collar_lining','right_shoe',[7762],1101,'top'),(1207,'Laces','laces','upper_details_laces_right',[967],1103,'top'),(1208,'Top eyelets','top_eyelets','upper_details_laces_right',[2380,2588,2808,2188],1103,'top'),(1209,'Midsole','midsole','right_shoe',[3,7235],1101,'side'),(1210,'Outsole','outsole','right_shoe_insole',None,1102,'bottom'),(1211,'Sole trim','sole_trim','upper_details_laces_right',[3214,3674],1103,'side')]
original={o.name:o for o in bpy.data.objects if o.type=='MESH'};lookup={}
for name,obj in original.items():
    m=obj.data;parent=list(range(len(m.vertices)))
    def find(a):
        while parent[a]!=a:parent[a]=parent[parent[a]];a=parent[a]
        return a
    for e in m.edges:
        a,b=map(find,e.vertices)
        if a!=b:parent[b]=a
    lookup[name]=[find(p.vertices[0]) for p in m.polygons]
report=[];outputs=[]
for id,label,name,src,keys,legacy,view in regions:
    obj=original[src];m=obj.data;polys=[p for p in m.polygons if keys is None or lookup[src][p.index] in keys]
    assert polys,'Missing region '+name
    nm=bpy.data.meshes.new(name+'_geometry');nm.from_pydata([tuple(v.co) for v in m.vertices],[],[tuple(p.vertices) for p in polys]);nm.update()
    uv=nm.uv_layers.new(name='UVMap');normals=[]
    for new,old in zip(nm.polygons,polys):
        new.use_smooth=old.use_smooth
        for ni,oi in zip(new.loop_indices,old.loop_indices):uv.data[ni].uv=m.uv_layers.active.data[oi].uv;normals.append(tuple(m.corner_normals[oi].vector))
    nm.normals_split_custom_set(normals)
    out=bpy.data.objects.new(name,nm);bpy.context.collection.objects.link(out);out.matrix_world=obj.matrix_world.copy();mat=m.materials[0].copy();mat.name=name+'_surface';nm.materials.append(mat);outputs.append(out)
    report.append({'id':id,'name':label,'mesh':name,'sourceMesh':src,'islandKeys':keys,'sourceComponentId':legacy,'view':view,'triangles':len(polys)})
assert sum(r['triangles'] for r in report)==sum(len(o.data.polygons) for o in original.values()),'Every original face must appear exactly once'
for obj in original.values():bpy.data.objects.remove(obj,do_unlink=True)
bpy.ops.object.select_all(action='DESELECT')
for obj in outputs:obj.select_set(True)
bpy.context.view_layer.objects.active=outputs[0]
bpy.ops.export_scene.gltf(filepath=os.path.join(os.getcwd(),'assets/models/white-court-v2.glb'),export_format='GLB',use_selection=True,export_animations=False,export_cameras=False,export_lights=False,export_yup=True,export_materials='EXPORT',export_normals=True,export_texcoords=True)
with open('assets/models/component-mapping-v2.json','w') as f:json.dump({'templateId':101,'configurationVersion':2,'model':'assets/models/white-court-v2.glb','components':report,'totalTriangles':sum(r['triangles'] for r in report),'limitations':['Vamp and tongue form one continuous source surface and remain linked.','The stripe, stitching, lower eyelet holes, and external collar edges are baked into the side-panel textures; they have no separate controls.','The top two raised eyelets are independently mapped; other holes retain their panel appearance.','Upper/lower sole piping change together under Sole trim.','No geometry or construction variants, separate heel tab, or animation clips are supplied.']},f,indent=2)
# Prepared PBR appearances, using the actual UV atlas and retaining baked seams/normals.
def read(name):
    image=bpy.data.images.load(os.path.join(os.getcwd(),'assets/materials/source-'+name+'.png'));image.colorspace_settings.name='Non-Color';a=np.empty(len(image.pixels),dtype=np.float32);image.pixels.foreach_get(a);return a.reshape((image.size[1],image.size[0],4))
def save(name,a):
    image=bpy.data.images.new(name,width=a.shape[1],height=a.shape[0],alpha=True);image.colorspace_settings.name='Non-Color';image.pixels.foreach_set(np.clip(a,0,1).astype(np.float32).ravel());image.filepath_raw=os.path.join(os.getcwd(),'assets/materials/'+name+'.png');image.file_format='PNG';image.save()
base=read('base');normal=read('normal');h,w=base.shape[:2];y,x=np.mgrid[0:h,0:w];u=x/w;v=y/h
weave=(np.sin(u*np.pi*360)*np.sin(v*np.pi*360));grain=np.sin(u*2711+np.sin(v*71))*np.cos(v*2183+np.cos(u*93))
# Small normal perturbations preserve the lower-frequency stitching already in the original atlas.
for kind,detail,strength in [('woven',weave,.20),('grain',grain,.045)]:
    n=normal[:,:,:3]*2-1;n=n.copy();n[:,:,0]+=np.gradient(detail,axis=1)*strength;n[:,:,1]+=np.gradient(detail,axis=0)*strength;n/=np.maximum(np.linalg.norm(n,axis=2,keepdims=True),.0001);out=normal.copy();out[:,:,:3]=n*.5+.5;save(kind+'-normal',out)
    surface=base.copy();surface[:,:,:3]*=(1+detail[:,:,None]*(.10 if kind=='woven' else .025));save(kind+'-solid',surface)
for kind in ['original','woven','grain']:
    surface=base.copy()
    if kind=='woven':surface[:,:,:3]*=1+weave[:,:,None]*.10
    if kind=='grain':surface[:,:,:3]*=1+grain[:,:,None]*.025
    for pattern in ['pinstripe','microcheck']:
        stripe=(np.mod(u*44,1)<.18)
        mask=stripe if pattern=='pinstripe' else ((np.mod(u*28,1)<.5) != (np.mod(v*28,1)<.5))
        a=surface.copy();a[:,:,:3]*=np.where(mask,.38,1)[:,:,None];save(kind+'-'+pattern,a)
print('DETAILED_EXPORT='+json.dumps(report))
