#!/usr/bin/env python3
"""Builds the Vintidia website. One layout.html, pages/*.html, two languages: [[English||العربية]].
   python3 build.py            -> ../public/preview (noindex)
   python3 build.py --out DIR  -> DIR/preview, to test before replacing the preview
   python3 build.py --live     -> ../public (backs up index.html first)"""
import re, shutil, subprocess, sys, time, hashlib, pathlib, zipfile
here = pathlib.Path(__file__).resolve().parent; sys.path.insert(0, str(here)); from content import GEN; import lessons, plugindocs
live = '--live' in sys.argv
out = here.parent / 'public' / ('' if live else 'preview')
if '--out' in sys.argv: out = pathlib.Path(sys.argv[sys.argv.index('--out') + 1]) / 'preview'
base = '/' if live else '/preview/'
CONTACT = 'info@vintidia.com'
kit = here.parent.parent / 'Vintidia-Brand-Kit_last/5-arabic'
A = out / 'assets'; (A / 'fonts').mkdir(parents=True, exist_ok=True)
if live and (out / 'index.html').exists():
    shutil.copy(out / 'index.html', here.parent / 'backup' / f'index-{time.strftime("%Y%m%d%H%M%S")}.html')
for f in (here / 'assets').rglob('*'):
    if f.is_file() and f.suffix != '.md' and f.parent.name != '3d': (A / f.relative_to(here / 'assets')).parent.mkdir(parents=True, exist_ok=True); shutil.copy(f, A / f.relative_to(here / 'assets'))
# The Arabic header logo: the kit's own file without its background and slogan (too small to read in a header).
for v, name in (('light', 'logo-ar'), ('dark', 'logo-ar-white')):
    s = (kit / f'vintidia-arabic-logo-{v}.svg').read_text()
    s = re.sub(r'<rect x="0" y="0" width="100%"[^>]*/>', '', s, count=1)
    s = re.sub(r'<path transform="translate\(47\.48 61\.91\)"[^>]*/>', '', s, count=1)
    s = re.sub(r'viewBox="[^"]*" width="[^"]*" height="[^"]*"', 'viewBox="56 22 464 116" width="464" height="116"', s, count=1)
    s = s.replace('translate(347.38 -54.40)', 'translate(347.38 -88.40)')  # centre the mark on the word
    (A / f'{name}.svg').write_text(s)
# the SDK and the finished example, always the tested files of Vintidia Core
def pack(name, top, *folders):
    files = {}
    for d in folders: files |= {str(p.relative_to(d)): p for p in sorted(d.rglob('*')) if p.is_file() and p.name != '.env'}
    with zipfile.ZipFile(A / 'academy' / name, 'w', zipfile.ZIP_DEFLATED) as z:
        for n, p in sorted(files.items()): z.writestr(zipfile.ZipInfo(f'{top}/{n}', (2026, 12, 15, 0, 0, 0)), p.read_bytes(), zipfile.ZIP_DEFLATED)
pack('vintidia-sdk.zip', 'vintidia-sdk', plugindocs.SDK / 'php')
pack('bookings-plugin.zip', 'bookings', plugindocs.SDK / 'php', plugindocs.BOOK)
ver = hashlib.md5(b''.join((here / 'assets' / f).read_bytes() for f in ('site.css', 'new.css', 'site.js', 'home.css', 'home.js', 'course.css')) + b''.join(x.read_bytes() for x in sorted((here / 'assets/ind').glob('*.svg')))).hexdigest()[:8]
SIGNUP_CONNECTED = False  # True once sign-up creates real accounts; until then the form must not ask visitors for a password on the live site
assert not live or SIGNUP_CONNECTED, 'sign-up is not connected to an account system yet'
layout = (here / 'layout.html').read_text(); layout2 = (here / 'layout2.html').read_text()
NEW = {'home', 'marketplace', 'industries', 'membership', 'academy', 'about', 'developers', 'signup', 'login', 'academy-register', 'academy-login', 'developers-register', 'developers-login'}  # pages already in the new design
def photo(m):  # photos/NAME.jpg|png|webp from the owner, made smaller for the web; until it arrives the preview shows its place
    n = m.group(1); src = next((p for p in (here / 'photos').glob(n + '.*') if p.suffix.lower() in ('.jpg', '.jpeg', '.png', '.webp')), None)
    if not src and (here / 'assets/ind' / f'{n}.svg').exists(): return f'<img src="{{{{base}}}}assets/ind/{n}.svg?v={ver}" {"width=600 height=480" if n == "main" else "width=480 height=360"} alt="" loading="lazy">'
    if not src:
        assert not live, f'photo missing: {n}'
        return f'<span class="slot" role="img" aria-label="[[Photo to come||مكان الصورة]]"><b>[[Your photo||صورتك هنا]]</b><bdi>{n}.jpg</bdi></span>'
    (A / 'photos').mkdir(exist_ok=True); dst = A / 'photos' / f'{n}.webp'
    subprocess.run(['convert', str(src), '-auto-orient', '-resize', '1600x1600>', '-strip', '-quality', '82', str(dst)], check=True)
    w, h = subprocess.check_output(['identify', '-format', '%w %h', str(dst)], text=True).split()
    return f'<img src="{{{{base}}}}assets/photos/{n}.webp" width="{w}" height="{h}" alt="{m.group(2) or ""}"{"" if m.group(2) else " loading=lazy"}>'
def icon(m):  # Tabler icons (MIT), icons/
    s = (here / 'icons' / (m.group(1) + '.svg')).read_text()
    return '<svg class="i" viewBox="0 0 24 24" aria-hidden="true">' + ''.join(re.findall(r'<path (?!stroke="none")[^>]*/>', s)) + '</svg>'
inc = lambda m: re.sub(r'\{\{>([\w-]+)\}\}', inc, GEN[m.group(1)]() if m.group(1) in GEN else (here / 'parts' / (m.group(1) + '.html')).read_text())
PAGES = ['home', 'marketplace', 'industries', 'membership', 'academy', 'about', 'developers', 'signup', 'login', 'academy-register', 'academy-login', 'developers-register', 'developers-login']
def sources():  # (name, path, meta, body) of every page: pages/*.html, then the academy lessons
    for name in PAGES:
        top, body = (here / 'pages' / f'{name}.html').read_text().split('\n---\n', 1)
        yield name, '' if name == 'home' else name.replace('-', '/') + '/', dict(l.split(': ', 1) for l in top.splitlines()), body
    yield 'developers', *plugindocs.reference()
    for path, title, desc, body in lessons.pages(): yield 'academy', path, {'title': title, 'desc': desc}, body
for name, page, meta, body in sources():
    for i, lang in enumerate(('en', 'ar')):
        h = (layout2 if name in NEW else layout).replace('{{title}}', meta['title']).replace('{{desc}}', meta['desc']).replace('{{body}}', body).replace('{{cta}}', '' if name in NEW | {'signup', 'login'} else '{{>cta}}')
        if name == 'home': h = h.replace('<script>/* Loader', '<link rel="stylesheet" href="{{base}}assets/home.css?v={{ver}}">\n<script>/* Loader').replace('</head>', '<script src="{{base}}assets/home.js?v={{ver}}" defer></script>\n</head>').replace('<header class="top">', '<header class="top down">')
        if '<div class="cr">' in h: h = h.replace('<script>/* Loader', '<link rel="stylesheet" href="{{base}}assets/course.css?v={{ver}}">\n<script>/* Loader').replace('<header class="top">', '<header class="top down">')
        h = re.sub(r'\{\{>([\w-]+)\}\}', inc, h)
        h = re.sub(r'\{\{photo:(\w+)(?:\|([^}]*))?\}\}', photo, h)
        h = re.sub(r'\[\[(.*?)\|\|(.*?)\]\]', lambda m: m.group(i + 1).strip(), h, flags=re.S)
        vals = dict(lang=lang, dir='rtl' if lang == 'ar' else 'ltr', base=base, contact=CONTACT, ver=ver, page=page, name=name,
                    logo=f'logo-{lang}', home=base + ('ar/' if lang == 'ar' else ''),
                    other=base + ('' if lang == 'ar' else 'ar/'), otherlang='en' if lang == 'ar' else 'ar',
                    robots='index,follow' if live else 'noindex,nofollow')
        h = re.sub(r'\{\{i:([\w-]+)\}\}', icon, h)
        h = re.sub(r'\{\{(\w+)\}\}', lambda m: vals[m.group(1)], h)
        assert '[[' not in h and '{{' not in h
        d = out / ('ar' if lang == 'ar' else '') / page; d.mkdir(parents=True, exist_ok=True); (d / 'index.html').write_text(h)
# addresses of the earlier courses lead to the new one
for old in ['sdk', *('sdk/' + x for x in ('start', 'developer-mode', 'describe', 'call', 'practice', 'events', 'api', 'test', 'go-live')), 'set-up', 'create', 'manifest', 'table', 'screens', 'translate']:
    for l in ('', 'ar/'):
        d = out / l / 'academy/build' / old; d.mkdir(parents=True, exist_ok=True)
        (d / 'index.html').write_text(f'<!doctype html><meta charset="utf-8"><meta name="robots" content="noindex"><title>Vintidia</title><meta http-equiv="refresh" content="0;url={base}{l}academy/build/"><a href="{base}{l}academy/build/">Vintidia Academy</a>')
for old in ('Bookings.zip', 'Rates.zip'): shutil.copy(A / 'academy/bookings-plugin.zip', A / 'academy' / old)
print('built', out)
