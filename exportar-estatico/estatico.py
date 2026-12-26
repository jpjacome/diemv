"""Static copy of the DIEM V page, from diemv/: (PowerShell) php exportar-estatico/cities.php app estatico/api; php exportar-estatico/render.php app / exportar-estatico/home.html; php exportar-estatico/render.php app /privacidad exportar-estatico/privacidad.html; then python -I exportar-estatico/estatico.py app estatico"""
import json, re, shutil, sys, urllib.request
from pathlib import Path

APP, OUT = Path(sys.argv[1]), Path(sys.argv[2])
SITE = sys.argv[3] if len(sys.argv) > 3 else 'https://drpixel.app/diemv/'   # where the copy lives: the share tags need it whole
BASE = 'http://diemv.test/'

def get(path, raw=False):
    req = urllib.request.Request(BASE + path, headers={'Accept': 'application/json' if path.startswith('api/') else 'text/html'})
    with urllib.request.urlopen(req) as r:
        data = r.read()
        return (data, r.headers.get('Content-Type', '')) if raw else data.decode('utf-8')

def write(rel, text):
    p = OUT / rel
    p.parent.mkdir(parents=True, exist_ok=True)
    p.write_text(text, encoding='utf-8', newline='\n')

# 1. the public files (not PHP, not the admin's Filament files, not the dev-server marker)
for name in ['build', 'data', 'images']:
    shutil.rmtree(OUT / name, ignore_errors=True)
    shutil.copytree(APP / 'public' / name, OUT / name)
for name in ['favicon.ico', 'favicon.png', 'favicon.svg', 'ladrillo.png', 'og.png']:
    shutil.copy2(APP / 'public' / name, OUT / name)
shutil.rmtree(OUT / 'storage', ignore_errors=True)
shutil.copytree(APP / 'storage' / 'app' / 'public', OUT / 'storage')
for css in (OUT / 'build' / 'assets').glob('*.css'):          # fonts sit next to the CSS: relative, so any folder works
    css.write_text(re.sub(r'url\((["\']?)/build/assets/', r'url(\1', css.read_text(encoding='utf-8')), encoding='utf-8', newline='\n')

# 2. the data the page asks for, frozen as files
world = json.loads(get('api/mundo'))
write('api/mundo.json', json.dumps(world, ensure_ascii=False))
for iso in world['visits']:
    write(f'api/mundo/{iso}.json', get(f'api/mundo/{iso}'))
write('api/ubicacion.json', '{}')                              # no server to read the IP: the page guesses from the time zone
voices = json.loads(get('api/voces?todas=1'))
for v in voices['voices']:
    data, kind = get(v['url'].replace(BASE, ''), raw=True)
    ext = {'audio/mpeg': 'mp3', 'audio/mp4': 'm4a', 'audio/ogg': 'ogg', 'audio/webm': 'webm', 'audio/wav': 'wav'}.get(kind.split(';')[0], 'mp3')
    (OUT / 'voces').mkdir(exist_ok=True)
    (OUT / 'voces' / f"{v['id']}.{ext}").write_bytes(data)
    v['url'] = f"voces/{v['id']}.{ext}"
write('api/voces.json', json.dumps(voices, ensure_ascii=False))

# 3. the pages, with every address made relative
routes = {
    'cities': 'api/ciudades', 'world': 'api/mundo.json', 'country': 'api/mundo/XX.json', 'location': 'api/ubicacion.json',
    'voices': 'api/voces.json', 'fans': 'api/fans', 'audios': 'api/audios', 'events': 'api/eventos',
}
shim = Path(__file__).with_name('shim.js').read_text(encoding='utf-8')

def localise(html):
    html = re.sub(r'"routes":\{.*?\}', '"routes":' + json.dumps(routes, separators=(',', ':')), html, count=1)
    html = html.replace(BASE + 'privacidad', 'privacidad.html').replace(BASE, '').replace(BASE.rstrip('/'), './')
    html = html.replace('href="./"', 'href="index.html"')
    html = re.sub(r'(<meta (?:property|name)="(?:og|twitter):image" content=")og\.png"', r'\g<1>' + SITE + 'og.png?v=3"', html)
    html = html.replace('<meta property="og:url" content="./">', f'<meta property="og:url" content="{SITE}">')
    html = html.replace('<link rel="canonical" href="index.html">', f'<link rel="canonical" href="{SITE}">')
    return html

import subprocess
def page(path):
    html = Path(__file__).with_name({'/': 'home.html', '/privacidad': 'privacidad.html'}[path]).read_text(encoding='utf-8')   # rendered by render.php
    assert '5173' not in html and 'herd-studio' not in html
    return localise(html)

home = page('/')
home = home.replace('<script type="application/json" id="diemv-config">', '<script>' + shim + '</script>\n<script type="application/json" id="diemv-config">', 1)
write('index.html', home)
write('privacidad.html', page('/privacidad'))
print('ok', len(world['visits']), 'countries,', len(voices['voices']), 'voices')
