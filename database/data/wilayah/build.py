#!/usr/bin/env python3
"""Bangun ulang file JSON wilayah dari db/wilayah.sql (repo github.com/cahyadsn/wilayah).
Pemakaian: python3 build.py /path/ke/wilayah.sql
Hasil: root.json (provinsi), {kode_prov}.json (kab/kota), {kode_kab}.json (kecamatan). Desa/kelurahan tidak dimasukkan."""
import json, os, re, sys

src = sys.argv[1]
out = os.path.dirname(os.path.abspath(__file__))
text = open(src, encoding='utf-8', errors='replace').read()
rows = re.findall(r"^\('([0-9.]+)','((?:[^']|'')*)'\)[,;]\s*$", text, flags=re.M)

groups = {}
for code, name in rows:
    depth = code.count('.')
    if depth > 2:
        continue
    parent = 'root' if depth == 0 else code.rsplit('.', 1)[0]
    groups.setdefault(parent, []).append({'code': code, 'name': name.replace("''", "'")})

for old in os.listdir(out):
    if old.endswith('.json'):
        os.remove(os.path.join(out, old))
for parent, items in groups.items():
    items.sort(key=lambda r: r['code'])
    with open(os.path.join(out, parent + '.json'), 'w', encoding='utf-8') as f:
        json.dump(items, f, ensure_ascii=False, separators=(',', ':'))
print(len(groups), 'file,', sum(len(v) for v in groups.values()), 'baris')
