import bpy,json,os
from mathutils import Vector
bpy.ops.object.select_all(action='SELECT');bpy.ops.object.delete(use_global=False)
bpy.ops.import_scene.gltf(filepath=os.path.join(os.getcwd(),'assets/models/white-court-v1.glb'))
report=[]
for obj in [o for o in bpy.data.objects if o.type=='MESH']:
    mesh=obj.data;n=len(mesh.vertices);parent=list(range(n))
    def find(a):
        while parent[a]!=a:parent[a]=parent[parent[a]];a=parent[a]
        return a
    for e in mesh.edges:
        a,b=map(find,e.vertices)
        if a!=b:parent[b]=a
    groups={}
    for p in mesh.polygons:groups.setdefault(find(p.vertices[0]),[]).append(p.index)
    islands=[]
    for key,faces in groups.items():
        ids=set(v for f in faces for v in mesh.polygons[f].vertices);vs=[obj.matrix_world@mesh.vertices[v].co for v in ids]
        lo=[min(v[i] for v in vs) for i in range(3)];hi=[max(v[i] for v in vs) for i in range(3)]
        islands.append({'key':key,'faces':len(faces),'vertices':len(ids),'min':lo,'max':hi,'center':[(a+b)/2 for a,b in zip(lo,hi)]})
    islands.sort(key=lambda i:i['faces'],reverse=True);report.append({'object':obj.name,'islands':islands})
with open('assets/models/region-analysis.json','w') as f:json.dump(report,f,indent=2)
for r in report:print('REGIONS='+json.dumps({'object':r['object'],'count':len(r['islands']),'islands':r['islands'][:45]}))
