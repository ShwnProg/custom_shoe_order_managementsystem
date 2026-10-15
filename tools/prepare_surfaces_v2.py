import bpy,os,numpy as np
root=os.getcwd();folder=os.path.join(root,'assets/materials/surface-v2');os.makedirs(folder,exist_ok=True)
def read(path):
 im=bpy.data.images.load(os.path.join(root,path));im.colorspace_settings.name='Non-Color';a=np.empty(len(im.pixels),dtype=np.float32);im.pixels.foreach_get(a);return a.reshape(im.size[1],im.size[0],4)
def save(name,a):
 im=bpy.data.images.new(name,width=a.shape[1],height=a.shape[0],alpha=True);im.colorspace_settings.name='Non-Color';im.pixels.foreach_set(np.clip(a,0,1).astype(np.float32).ravel());im.filepath_raw=os.path.join(folder,name+'.png');im.file_format='PNG';im.save()
def blur(a,sigma):
 fy=np.fft.fftfreq(a.shape[0])[:,None];fx=np.fft.fftfreq(a.shape[1])[None,:];kernel=np.exp(-2*np.pi*np.pi*sigma*sigma*(fx*fx+fy*fy));return np.stack([np.fft.ifft2(np.fft.fft2(a[:,:,i])*kernel).real for i in range(a.shape[2])],axis=2)
base=read('assets/materials/source-base.png');norm=read('assets/materials/source-normal.png')
# Suppress the old photographed microfabric; retain larger stitching, panel edges and construction shading.
soft=blur(base,1.25)
# Restore strong stitch/edge pixels while suppressing low-contrast photographed fuzz.
edge=np.max(np.abs(base[:,:,:3]-soft[:,:,:3]),axis=2,keepdims=True);mask=np.clip((edge-.025)/.045,0,1);soft[:,:,:3]=soft[:,:,:3]*(1-mask)+base[:,:,:3]*mask
# The supported fabric islands are neutral; keep their luminance rather than tinting a photograph.
lum=np.mean(soft[:,:,:3],axis=2,keepdims=True);soft[:,:,:3]=np.repeat(lum,3,axis=2)
soft[:,:,3]=base[:,:,3];save('construction-base',soft)
n=blur(norm[:,:,:3]*2-1,1.15);n/=np.maximum(np.linalg.norm(n,axis=2,keepdims=True),.001);a=norm.copy();a[:,:,:3]=n*.5+.5;save('construction-normal',a)
N=256;y,x=np.mgrid[0:N,0:N];u=x/N;v=y/N;rng=np.random.default_rng(4812)
# Periodic, low-relief woven thread crossings; no displacement or geometry changes.
thread_u=np.cos(u*2*np.pi*8);thread_v=np.cos(v*2*np.pi*8);cross=np.sin(u*2*np.pi*4)*np.sin(v*2*np.pi*4)
weave=.32*(thread_u+thread_v)+.18*cross*(thread_u-thread_v)
noise=rng.random((N,N,1)).astype(np.float32);grain=blur(np.repeat(noise,3,axis=2),1.3)[:,:,0];grain=(grain-grain.mean())/max(grain.std(),.0001);grain=np.tanh(grain*.65)*.24
for kind,height in [('woven',weave),('grain',grain)]:
 dx=(np.roll(height,-1,axis=1)-np.roll(height,1,axis=1))*.5;dy=(np.roll(height,-1,axis=0)-np.roll(height,1,axis=0))*.5
 normal=np.stack([-dx*5,-dy*5,np.ones_like(height)],axis=2);normal/=np.linalg.norm(normal,axis=2,keepdims=True);a=np.ones((N,N,4));a[:,:,:3]=normal*.5+.5;save(kind+'-normal-tile',a)
 a=np.ones((N,N,4));a[:,:,:3]=(.88+height[:,:,None]*.09);save(kind+'-color-tile',a)
 # Neutral directional-lit surface sample, enlarged to reveal the actual procedural structure.
 sample=np.ones((N,N,4));light=np.array([-.45,.5,.74]);light/=np.linalg.norm(light);shade=np.clip((normal@light)*.36+.55,0,1);sample[:,:,:3]=shade[:,:,None];save('sample-'+kind,sample)
sample=np.ones((N,N,4));sample[:,:,:3]=(.75+np.cos(u*2*np.pi)*.025)[:,:,None];save('sample-matte',sample)
# Source-detail sample remains distinct from the new regular weave and irregular fine grain.
sample=base[390:646,140:396,:].copy();sample[:,:,:3]=np.mean(sample[:,:,:3],axis=2,keepdims=True);save('sample-original',sample)
print('SURFACE_V2_READY')