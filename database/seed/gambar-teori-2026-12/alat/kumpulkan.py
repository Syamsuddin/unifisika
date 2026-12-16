"""Kumpulkan kandidat gambar teori dari Wikimedia Commons (paket gambar-teori-2026-12).

Hanya memakai pustaka standar. Jalankan dengan python3 -I:
    python3 -I kumpulkan.py teori.json KELUARAN [--only slug,slug] [--redo status,status]

teori.json: daftar {slug, name_id, name_en, wiki_url}; wiki_url = sumber Wikipedia klaim teori.
Teori tanpa sumber Wikipedia dicocokkan dengan artikel berjudul PERSIS nama en lalu nama id
(bukan halaman disambiguasi); pencocokan ini ditandai match=judul-persis untuk ditinjau.
--redo mengulang hanya teori berstatus tertentu di kandidat.json (mis. galat,tanpa_wikipedia).
Untuk tiap teori: gambar halaman BERLISENSI BEBAS (pageimages, pilicense=free) -> metadata Commons
(extmetadata) -> unduh cuplikan 960 px ke KELUARAN/mentah/. Hasil dan alasan penolakan ditulis ke
KELUARAN/kandidat.json. Tidak ada isi fisika yang dibuat: gambar, keterangan, dan kredit berasal dari Commons.
"""

import html
import json
import re
import sys
import time
import urllib.parse
import urllib.request
from pathlib import Path

UA = 'UNIFISIKA-gambar-teori/1.0 (pengumpul gambar berlisensi bebas)'
API = 'https://{lang}.wikipedia.org/w/api.php'
WIDTH = 960
# docs/20 #11 dan docs/26: hanya lisensi bebas. GFDL-saja tidak dipakai (menuntut teks lisensi penuh).
FREE = re.compile(r'^(Public domain|PD\b.*|CC0.*|CC BY(-SA)? [0-9.]+.*|CC BY(-SA)?)$', re.I)
# Foto potret tokoh tidak menjelaskan teorinya; tokoh sudah tampil di kartu teori lewat foto tokoh.
PORTRAIT = re.compile(r'portrait|people of|photographs of (men|women)|\b(men|women) of\b|headshot|in \d{4} photograph', re.I)


def get(params, lang='en'):
    query = urllib.parse.urlencode({**params, 'format': 'json', 'formatversion': '2'})
    request = urllib.request.Request(f'{API.format(lang=lang)}?{query}', headers={'User-Agent': UA})
    for attempt in range(5):
        try:
            with urllib.request.urlopen(request, timeout=30) as response:
                return json.load(response)
        except Exception:  # jaringan/429: tunggu makin lama lalu ulangi
            time.sleep(5 * (attempt + 1))
    raise RuntimeError(f'gagal: {params}')


def download(url, target):
    request = urllib.request.Request(url, headers={'User-Agent': UA})
    for attempt in range(4):
        try:
            with urllib.request.urlopen(request, timeout=60) as response:
                target.write_bytes(response.read())
                return
        except Exception:
            time.sleep(2 * (attempt + 1))
    raise RuntimeError(f'gagal unduh: {url}')


def text(value, limit):
    """HTML extmetadata -> teks polos satu baris."""
    plain = html.unescape(re.sub(r'<[^>]+>', ' ', value or ''))
    plain = re.sub(r'\s+', ' ', plain).strip()
    return plain if len(plain) <= limit else plain[: limit - 1].rstrip() + '…'


def title_of(url):
    match = re.match(r'https?://en\.wikipedia\.org/wiki/(.+)$', url or '')
    return urllib.parse.unquote(match.group(1)).replace('_', ' ') if match else None


def exact_title(theory):
    """Artikel berjudul persis nama teori (en lalu id); halaman hilang atau disambiguasi ditolak."""
    for lang, name in (('en', theory.get('name_en')), ('id', theory.get('name_id'))):
        if not name or name.lower() == 'null':
            continue
        page = get({'action': 'query', 'titles': name, 'prop': 'pageprops', 'ppprop': 'disambiguation',
                    'redirects': '1'}, lang)['query']['pages'][0]
        if page.get('missing') or 'disambiguation' in page.get('pageprops', {}):
            continue
        return lang, page['title']
    return None


def candidate(theory):
    title, lang, match = title_of(theory.get('wiki_url')), 'en', 'sumber'
    if not title:
        found = exact_title(theory)
        if not found:
            return {'status': 'tanpa_wikipedia'}
        (lang, title), match = found, 'judul-persis'
    page = get({'action': 'query', 'prop': 'pageimages', 'piprop': 'name', 'pilicense': 'free',
                'titles': title, 'redirects': '1'}, lang)['query']['pages'][0]
    name = page.get('pageimage')
    if not name:
        return {'status': 'tanpa_gambar_bebas', 'wiki_lang': lang, 'wiki_title': page.get('title', title), 'match': match}
    info = get({'action': 'query', 'prop': 'imageinfo', 'iiprop': 'url|size|mime|extmetadata',
                'iiurlwidth': str(WIDTH), 'titles': f'File:{name}'}, lang)['query']['pages'][0]['imageinfo'][0]
    meta = {k: v.get('value', '') for k, v in info.get('extmetadata', {}).items()}
    row = {
        'wiki_lang': lang,
        'wiki_title': page.get('title', title),
        'match': match,
        'commons_file': name,
        'mime': info.get('mime'),
        'source_url': info.get('descriptionurl'),
        'license': text(meta.get('LicenseShortName'), 80),
        'artist': text(meta.get('Artist'), 200),
        'credit': text(meta.get('Credit'), 200),
        'description_en': text(meta.get('ImageDescription'), 400),
        'categories': meta.get('Categories', ''),
    }
    if not FREE.match(row['license']):
        return {**row, 'status': 'lisensi_tidak_bebas'}
    if PORTRAIT.search(row['categories'] + ' ' + name):
        return {**row, 'status': 'potret'}
    # Cuplikan diam: SVG -> PNG, video -> JPG bingkai, raster besar -> 960 px.
    url = info.get('thumburl') or info.get('url')
    return {**row, 'status': 'ok', 'download_url': url}


def main():
    source, out = Path(sys.argv[1]), Path(sys.argv[2])
    only = set(sys.argv[sys.argv.index('--only') + 1].split(',')) if '--only' in sys.argv else None
    (out / 'mentah').mkdir(parents=True, exist_ok=True)
    result_path = out / 'kandidat.json'
    results = json.loads(result_path.read_text()) if result_path.exists() else {}
    redo = set(sys.argv[sys.argv.index('--redo') + 1].split(',')) if '--redo' in sys.argv else None
    theories = [t for t in json.loads(source.read_text()) if not only or t['slug'] in only]
    if redo:
        theories = [t for t in theories if results.get(t['slug'], {}).get('status') in redo]
    for i, theory in enumerate(theories, 1):
        slug = theory['slug']
        try:
            row = candidate(theory)
            if row['status'] == 'ok':
                ext = Path(urllib.parse.urlparse(row['download_url']).path).suffix.lower() or '.img'
                target = out / 'mentah' / f'{slug}{ext}'
                download(row['download_url'], target)
                row['raw'] = target.name
        except Exception as error:  # dicatat, bukan dihentikan
            row = {'status': 'galat', 'error': str(error)}
        results[slug] = {'slug': slug, **row}
        print(f'[{i}/{len(theories)}] {slug}: {row["status"]}', flush=True)
        result_path.write_text(json.dumps(results, ensure_ascii=False, indent=1))
        time.sleep(1.5)


if __name__ == '__main__':
    main()
