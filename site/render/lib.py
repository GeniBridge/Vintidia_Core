import bpy,math,re,sys
from mathutils import Vector
from svgpathtools import parse_path
C=lambda h:tuple(((int(h[i:i+2],16)/255)/12.92 if int(h[i:i+2],16)/255<=.04045 else ((int(h[i:i+2],16)/255+.055)/1.055)**2.4) for i in(1,3,5))+(1,)
HEX=dict(blue='#0044B4',azure='#2E8BEE',navy='#06296E',green='#06916C',white='#E9EEF9',slab='#E3EAF8',socket='#C9D6F2',deep='#0B225F')
def reset(w,h,samples=96,transparent=True):
    bpy.ops.wm.read_factory_settings(use_empty=True); s=bpy.context.scene
    s.render.engine='CYCLES'; s.cycles.device='CPU'; s.cycles.samples=samples; s.cycles.use_denoising=True; s.cycles.use_adaptive_sampling=True; s.cycles.max_bounces=6
    s.render.resolution_x=w; s.render.resolution_y=h; s.render.film_transparent=transparent; s.view_settings.view_transform='Standard'; s.render.threads_mode='FIXED'; s.render.threads=5
    s.render.image_settings.file_format='PNG'; s.render.image_settings.color_mode='RGBA'
    W=bpy.data.worlds.new('w'); s.world=W; W.use_nodes=True; W.node_tree.nodes['Background'].inputs[0].default_value=C('#DCE8FF'); W.node_tree.nodes['Background'].inputs[1].default_value=.55
    return s
_m={}
def mat(name,rough=.42,coat=.22,emit=0):
    k=(name,rough,coat,emit); m=bpy.data.materials.get(str(k))
    if m: return m
    m=bpy.data.materials.new(str(k)); m.use_nodes=True; b=m.node_tree.nodes['Principled BSDF']; b.inputs['Base Color'].default_value=C(HEX.get(name,name)); b.inputs['Roughness'].default_value=rough; b.inputs['Specular IOR Level'].default_value=.13; b.inputs['Coat Weight'].default_value=coat; b.inputs['Coat Roughness'].default_value=.12
    if emit: b.inputs['Emission Color'].default_value=C(HEX.get(name,name)); b.inputs['Emission Strength'].default_value=emit
    return m
def rrect(w,h,r,z0,z1,bev,m,x=0,y=0,seg=10):
    cu=bpy.data.curves.new('r','CURVE'); cu.dimensions='2D'; cu.fill_mode='BOTH'; sp=cu.splines.new('POLY'); P=[]
    hw,hh,r=w/2-bev,h/2-bev,max(r-bev,.001); n=12
    for cx,cy,a in((hw-r,hh-r,0),(-hw+r,hh-r,90),(-hw+r,-hh+r,180),(hw-r,-hh+r,270)):
        for i in range(n+1): t=math.radians(a+90*i/n); P.append((cx+r*math.cos(t),cy+r*math.sin(t),0,1))
    sp.points.add(len(P)-1); [setattr(sp.points[i],'co',p) for i,p in enumerate(P)]; sp.use_cyclic_u=True
    cu.extrude=max((z1-z0)/2-bev,.0005); cu.bevel_depth=bev; cu.bevel_resolution=seg
    o=bpy.data.objects.new('r',cu); bpy.context.collection.objects.link(o); o.location=(x,y,(z0+z1)/2); o.data.materials.append(m); return o
def tomesh(o):
    dg=bpy.context.evaluated_depsgraph_get(); me=bpy.data.meshes.new_from_object(o.evaluated_get(dg)); n=bpy.data.objects.new('m',me); n.matrix_world=o.matrix_world.copy(); n.location=o.location; bpy.context.collection.objects.link(n); bpy.data.objects.remove(o); return n
def icon(name,size,z,m,x=0,y=0,th=.032):
    "Tabler icon as one clean solid: tubes and round ends fused together, then flattened a little"
    s=open(f'/w/icons/{name}.svg').read(); ends=[]
    cu=bpy.data.curves.new('i','CURVE'); cu.dimensions='3D'; cu.bevel_depth=th; cu.bevel_resolution=6; cu.use_fill_caps=True
    P=lambda p:((p.real-12)/24*size,-(p.imag-12)/24*size,0)
    for d in re.findall(r'<path (?:(?!stroke="none")[^>])*?\bd="([^"]+)"',s):
        if d.startswith('M0 0h24'): continue
        for sub in parse_path(d).continuous_subpaths():
            pts=[]
            for seg in sub:
                n=1 if type(seg).__name__=='Line' else 16
                pts+=[seg.point(i/n) for i in range(n)]; ends.append(P(seg.point(0)))
            pts.append(sub[-1].point(1)); ends.append(P(pts[-1]))
            q=[pts[0]]; [q.append(p) for p in pts[1:] if abs(p-q[-1])>1e-3]
            if len(q)<2: continue
            sp=cu.splines.new('POLY'); sp.points.add(len(q)-1)
            for i,p in enumerate(q): sp.points[i].co=(*P(p),1)
    o=bpy.data.objects.new('i',cu); bpy.context.collection.objects.link(o); n=tomesh(o); import bmesh
    bm=bmesh.new(); bm.from_mesh(n.data)
    for e in {(round(a,4),round(b,4)) for a,b,_ in ends}: bmesh.ops.create_uvsphere(bm,u_segments=20,v_segments=14,radius=th,matrix=__import__('mathutils').Matrix.Translation((*e,0)))
    bm.to_mesh(n.data); bm.free()
    r=n.modifiers.new('r','REMESH'); r.mode='VOXEL'; r.voxel_size=th*.16; r.use_smooth_shade=True
    k=n.modifiers.new('k','SMOOTH'); k.factor=.5; k.iterations=8
    n.data.materials.clear(); n.data.materials.append(m); n.location=(x,y,z); n.scale=(1,1,.75); return n
def module(ic,col,x=0,y=0,z=0,s=1.0,h=.42):
    "one plugin block: body, a thin lighter foot, the icon in relief"
    light=col=='white'; parts=[rrect(s,s,.24*s,z,z+h,.055*s,mat(col,.3,.04),x,y)]
    parts.append(rrect(s*.8,s*.8,.18*s,z-.06,z+.02,.02,mat('navy' if not light else 'socket',.5,0),x,y))
    parts.append(icon(ic,.56*s,z+h,mat('blue' if light else 'white',.35,.2),x,y,.031*s)); return parts
def platform(nx,ny,cell=1.22,m=.2,full=()):
    W,H=nx*cell+m*2,ny*cell+m*2; slab=tomesh(rrect(W,H,.46,-.42,0,.05,mat('slab',.38,.35)))
    pos={}
    for i in range(nx):
        for j in range(ny):
            x=(i-(nx-1)/2)*cell; y=((ny-1)/2-j)*cell; pos[i,j]=(x,y)
            cut=tomesh(rrect(1.07,1.07,.27,-.11,.4,.004,mat('socket',.55,0),x,y,1)); b=slab.modifiers.new('b','BOOLEAN'); b.object=cut; b.operation='DIFFERENCE'; b.solver='EXACT'; cut.hide_render=True; cut.hide_viewport=True
            if (i,j) not in full:
                rrect(1.06,1.06,.27,-.13,-.105,.004,mat('socket',.6,0),x,y,1); bpy.ops.mesh.primitive_cylinder_add(radius=.07,depth=.03,location=(x,y,-.09),vertices=48); bpy.context.object.data.materials.append(mat('green',.3,.3,1.2))
    # thin brand line around the base
    rrect(W-.12,H-.12,.42,-.5,-.41,.02,mat('blue',.4,.3)); return pos,W,H
def light(loc,size,power,target=(0,0,0),col='#FFFFFF'):
    l=bpy.data.lights.new('a','AREA'); l.energy=power; l.size=size; l.color=C(col)[:3]; o=bpy.data.objects.new('a',l); bpy.context.collection.objects.link(o); o.location=loc; o.rotation_euler=(Vector(target)-Vector(loc)).to_track_quat('-Z','Y').to_euler()
def studio(): light((-5,4,8),6,560); light((7,-2,5),4,170,col='#CFE2FF'); light((0,8,3),5,160)
def floor(z=-.5):
    bpy.ops.mesh.primitive_plane_add(size=60,location=(0,0,z)); o=bpy.context.object; o.is_shadow_catcher=True; return o
def camera(loc,target,lens=70):
    c=bpy.data.cameras.new('c'); c.lens=lens; o=bpy.data.objects.new('c',c); bpy.context.collection.objects.link(o); o.location=loc; o.rotation_euler=(Vector(target)-Vector(loc)).to_track_quat('-Z','Y').to_euler(); bpy.context.scene.camera=o; return o
def shoot(p): bpy.context.scene.render.filepath=p; bpy.ops.render.render(write_still=True)

def lift(parts,dz):
    for p in parts: p.location.z+=dz
def finish(src,dst,white=False):
    "tint the shadow navy and soften it; objects stay as they are"
    import numpy as np
    im=bpy.data.images.load(src); W,H=im.size; a=np.empty(W*H*4,dtype=np.float32); im.pixels.foreach_get(a); a=a.reshape(H,W,4)
    d=np.clip(1-a[...,:3].max(-1)/.10,0,1); A=a[...,3].copy()
    navy=np.array([.10,.19,.47]); a[...,:3]=a[...,:3]*(1-d[...,None])+navy*d[...,None]
    k=d*(A<.9995)
    yy,xx=np.mgrid[0:H,0:W]; e=np.minimum(np.minimum(xx,W-1-xx)/W,np.minimum(yy,H-1-yy)/H); f=np.clip(e/.17,0,1); f=f*f*(3-2*f); a[...,3]*=1-k*(1-.48*f)
    if white: a[...,:3]=a[...,:3]*a[...,3:]+1-a[...,3:]; a[...,3]=1
    im.pixels.foreach_set(a.ravel()); im.filepath_raw=dst; im.file_format='PNG'; im.save(); bpy.data.images.remove(im)
def done(name): shoot('/w/out/raw.png'); finish('/w/out/raw.png',f'/w/out/{name}.png')
