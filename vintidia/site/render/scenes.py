import sys; sys.path.insert(0,'/w')
from lib import *
what,k,n=sys.argv[1].split(','),float(sys.argv[2]),int(sys.argv[3]); R=lambda w,h:reset(int(w*k),int(h*k),n)
H3={(0,0):('cash-register','blue'),(1,0):('users','white'),(2,0):('packages','azure'),(0,1):('file-invoice','green'),(1,1):('calendar-event','navy'),(2,1):('school','white'),(0,2):('tag','white'),(1,2):('sparkles','azure'),(2,2):('stack-2','blue')}
I=dict(restaurant=[('cash-register','blue'),('tools-kitchen-2','white'),('packages','azure'),('file-invoice','green')],shop=[('cash-register','blue'),('tag','white'),('packages','azure'),('file-invoice','green'),('users','navy')],clinic=[('calendar-event','azure'),('users','white'),('file-invoice','green')],academy=[('school','blue'),('id-badge-2','white'),('users','azure'),('file-invoice','green')],agency=[('users','azure'),('stack-2','blue'),('file-invoice','green'),('lifebuoy','white')],estate=[('building-estate','navy'),('users','white'),('signature','azure'),('file-invoice','green')])
P=[('pos','cash-register','blue'),('crm','users','azure'),('stock','packages','white'),('invoices','file-invoice','green'),('booking','calendar-event','navy'),('ai','sparkles','azure'),('products','tag','white'),('menu','tools-kitchen-2','blue'),('projects','stack-2','blue'),('tickets','lifebuoy','white'),('courses','school','navy'),('members','id-badge-2','azure'),('estate','building-estate','white'),('contracts','signature','navy'),('einvoice','file-certificate','green')]
def go(name):
    if name=='hero':
        R(1600,1300); pos,_,_=platform(3,3,full=[c for c in H3 if c!=(2,2)])
        for c,(i,col) in H3.items(): module(i,col,*pos[c],z=-.06 if c!=(2,2) else .62)
        studio(); floor(); camera((5.6,-9.2,8.8),(.02,-.12,.0),76)
    elif name in I:
        R(1200,900); cells=[(0,0),(1,0),(2,0),(0,1),(1,1),(2,1)]; use=dict(zip(cells,I[name])); pos,_,_=platform(3,2,full=use)
        for c,(i,col) in use.items(): module(i,col,*pos[c],z=-.06)
        studio(); floor(); camera((4.6,-8.8,8.2),(.05,-.1,0),84)
    elif name.startswith('p-'):
        _,i,col=next(p for p in P if p[0]==name[2:]); R(480,480); module(i,col,0,0,0,1.5,.56); studio(); floor(-.06); camera((2.6,-5.6,5.8),(.02,0,.22),108)
    elif name=='membership':
        R(1200,1200); full=[]; pos,_,_=platform(3,2,full=full)
        for c,(i,col) in {(0,0):('cash-register','blue'),(1,0):('packages','white'),(0,1):('file-invoice','green'),(1,1):('users','azure')}.items(): module(i,col,*pos[c],z=1.0)
        module('sparkles','navy',*pos[2,0],z=2.0)
        studio(); floor(); camera((5.2,-9.4,7.0),(.05,0,.85),72)
    elif name=='dev':
        R(1200,1200); rrect(2.1,2.1,.5,-.5,-.18,.06,mat('slab'));
        rrect(1.72,1.72,.4,.22,.32,.03,mat('navy'))
        for x in(-.5,-.17,.17,.5):
            for y in(-.5,.5): rrect(.2,.2,.05,.31,.38,.015,mat('green',.3,.3,.25),x,y)
        icon('code',1.0,.35,mat('white'),0,0,.035)
        rrect(1.9,1.9,.46,1.2,1.87,.1,mat('blue',.3,.04)); icon('calendar-event',1.06,2.42,mat('white'),0,0,.055)
        studio(); floor(); camera((5.2,-9.0,6.0),(0,0,.92),86)
    elif name=='steps':
        R(1400,1000)
        for x,h,i,c in((-1.75,.0,'user-check','azure'),(0,.62,'adjustments-horizontal','white'),(1.75,1.24,'code','blue')):
            rrect(1.62,1.9,.36,-.5,h,.06,mat('slab'),x,0); module(i,c,x,0,h+.03,1.1,.4)
        studio(); floor(); camera((-4.6,-10.4,6.2),(0,0,.42),78)
    elif name=='hub':
        R(1200,1200); rrect(3.7,3.7,.9,-.5,-.12,.09,mat('slab'))
        s=.031; import math as m
        bpy.ops.mesh.primitive_torus_add(major_radius=44*s,minor_radius=.075,major_segments=160,minor_segments=24,location=(0,0,-.03)); bpy.context.object.data.materials.append(mat('azure')); bpy.ops.object.shade_smooth()
        def puck(r,x,y,h,c):
            rrect(r*2,r*2,r,-.12,h,.05,mat(c),x,y)
        for a in range(6):
            t=m.radians(90-60*a); x,y=44*s*m.cos(t),44*s*m.sin(t)
            o=rrect(44*s,.2,.1,-.12,.04,.04,mat('azure'),0,0); o.rotation_euler=(0,0,t); o.location.x,o.location.y=x/2,y/2
            puck(11*s,x,y,.3,'blue' if a%2==0 else 'azure')
        rrect(38*s,38*s,19*s,-.12,.1,.04,mat('white'),0,0); rrect(28*s,28*s,14*s,-.1,.5,.07,mat('green'),0,0)
        studio(); floor(); camera((3.8,-7.6,8.2),(0,-.05,-.02),88)
    done(name); print('DONE',name,flush=True)
names=[]
for w in what: names+= list(I) if w=='inds' else ['p-'+p[0] for p in P] if w=='plugins' else [w]
for x in names: go(x)
