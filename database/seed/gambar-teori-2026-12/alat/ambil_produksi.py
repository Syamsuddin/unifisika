"""Ambil data graf produksi dari endpoint publik (hanya GET) untuk membuat ulang paket gambar teori.
python3 -I ambil_produksi.py KELUARAN_DIR
Hasil: graf.json (id), teori_en.json (daftar teori bahasa en), rumpun_en.json, detail/{slug}.json (bahasa id).
"""
import json, sys, time, urllib.request, urllib.parse
from pathlib import Path

BASE = 'https://unifisika.hsskab.id'
UA = 'UNIFISIKA-gambar-teori/1.0 (pembuatan ulang paket gambar)'
out = Path(sys.argv[1]); (out / 'detail').mkdir(parents=True, exist_ok=True)


def get(path):
    for attempt in range(6):
        try:
            req = urllib.request.Request(BASE + path, headers={'User-Agent': UA, 'Accept': 'application/json'})
            with urllib.request.urlopen(req, timeout=30) as r:
                return json.load(r)
        except urllib.error.HTTPError as e:
            if e.code == 404:
                return None
            time.sleep(10 * (attempt + 1))
        except Exception:
            time.sleep(5 * (attempt + 1))
    raise RuntimeError(path)


graf = get('/graf.json')
(out / 'graf.json').write_text(json.dumps(graf, ensure_ascii=False))
time.sleep(1.1)
(out / 'rumpun_en.json').write_text(json.dumps(get('/api/v1/rumpun?bahasa=en'), ensure_ascii=False))
items, page = [], 1
while True:
    time.sleep(1.1)
    d = get(f'/api/v1/teori?bahasa=en&per_halaman=100&halaman={page}')
    items += d['data']
    if len(d['data']) < 100:
        break
    page += 1
(out / 'teori_en.json').write_text(json.dumps(items, ensure_ascii=False))
slugs = [n['slug'] for n in graf['nodes'] if n['kind'] == 'theory']
print('teori', len(slugs), 'en', len(items), flush=True)
for i, slug in enumerate(slugs, 1):
    target = out / 'detail' / f'{slug}.json'
    if target.exists():
        continue
    time.sleep(1.1)
    d = get('/api/v1/teori/' + urllib.parse.quote(slug) + '?bahasa=id')
    target.write_text(json.dumps(d['data'] if d else None, ensure_ascii=False))
    if i % 50 == 0:
        print(f'[{i}/{len(slugs)}]', flush=True)
print('selesai', flush=True)
