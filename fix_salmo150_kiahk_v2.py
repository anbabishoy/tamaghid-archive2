#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""fix_salmo150_kiahk_v2.py — corregge SOLO il ritornello copto del Salmo 150 di Kiahk
   in assets/data/communion-database.json. Senza --apply stampa soltanto.
   Uso:  python3 fix_salmo150_kiahk_v2.py
         python3 fix_salmo150_kiahk_v2.py --apply
         python3 fix_salmo150_kiahk_v2.py --apply --key=NOME_CHIAVE   (se serve forzare)"""
import json, os, re, sys, glob
from collections import Counter

ROOT  = os.path.dirname(os.path.abspath(__file__))
APPLY = "--apply" in sys.argv
KEY   = None
for a in sys.argv[1:]:
    if a.startswith("--key="): KEY = a.split("=", 1)[1]

COR_UNI = "Ⲡⲙⲓⲥⲓ ⲉⲃⲟⲗϧⲉⲛ Ⲫⲓⲱⲧ ϧⲁϫⲱⲟⲩ ⲛ̀ⲛⲓⲉⲱⲛ ⲧⲏⲣⲟⲩ"
COR_CS  = "Pmici ebolqen Viwt qajwou `nniewn tyrou"
UNI   = re.compile(r'[\u2C80-\u2CFF\u03E2-\u03EF]')
KIAHK = re.compile(r'kiahk|kiak', re.I)
P150  = re.compile(r'150', re.I)
RIT   = re.compile(r'rit|refrain|ritornello', re.I)

def is_cs(s):  return bool(re.search(r'`[A-Za-z;:\[\]{}]', s)) and not UNI.search(s)
def is_cop(s): return bool(UNI.search(s)) or is_cs(s)
def repl(v):   return COR_UNI if UNI.search(v) else COR_CS

files = sorted(set(glob.glob(ROOT + "/assets/data/communion*database*.json")
                 + glob.glob(ROOT + "/assets/data/communion_database.json")))
print("file:", [os.path.relpath(f, ROOT) for f in files] or "NESSUNO")

def shallow(d):
    out = []
    for k, v in d.items():
        out.append(str(k))
        if isinstance(v, str): out.append(v)
    return " ".join(out)

tot = 0
for p in files:
    raw = open(p, encoding="utf-8").read()
    d = json.loads(raw)
    qual = []
    def walk(node, path):
        if isinstance(node, dict):
            txt = shallow(node) + " " + " ".join(path)
            if KIAHK.search(txt) and P150.search(txt): qual.append((node, path))
            for k, v in node.items(): walk(v, path + [str(k)])
        elif isinstance(node, list):
            for i, v in enumerate(node): walk(v, path + [str(i)])
    walk(d, [])
    # tieni solo le entry più interne (scarta i contenitori che hanno un figlio qualificato)
    entries = [(n, pa) for n, pa in qual
               if not any(pa2[:len(pa)] == pa and len(pa2) > len(pa) for _, pa2 in qual)]
    print(f"\nentry Kiahk+150 trovate: {len(entries)}")
    for n, pa in entries:
        print("  percorso:", " / ".join(pa))
        cops = [(k, v) for k, v in n.items() if isinstance(v, str) and is_cop(v)]
        cnt = Counter(v for _, v in cops)
        bersagli = []
        for k, v in cops:
            if v in (COR_UNI, COR_CS): continue
            if KEY:
                if k == KEY: bersagli.append((k, v))
            elif RIT.search(str(k)) or cnt[v] >= 2:
                bersagli.append((k, v))
        if not bersagli and not KEY:
            print("  NON so quale sia il ritornello; candidati copti nell'entry:")
            for k, v in cops: print(f"    chiave={k!r}: {v}")
            print("  rilancia con --key=CHIAVE per indicare quale sostituire.")
            continue
        for k, v in bersagli:
            print(f"  VECCHIO [{k}]: {v}")
            print(f"  NUOVO   [{k}]: {repl(v)}")
            if APPLY: n[k] = repl(v); tot += 1
    if APPLY and tot:
        m = re.search(r'\n( *)"', raw)
        ind = len(m.group(1)) if m else 0
        with open(p, "w", encoding="utf-8") as f:
            f.write(json.dumps(d, ensure_ascii=False, indent=ind))
print(f"\n{'[APPLICATO]' if APPLY else '[ANTEPRIMA]'} sostituzioni: {tot}")