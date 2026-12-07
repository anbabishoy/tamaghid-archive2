#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""fix_salmo150_kiahk.py — corregge il ritornello copto del Salmo 150 di Kiahk.
Uso: python3 fix_salmo150_kiahk.py            # anteprima
       python3 fix_salmo150_kiahk.py --apply   # applica"""
import json, os, re, sys, glob
from collections import Counter

ROOT  = os.path.dirname(os.path.abspath(__file__))
APPLY = "--apply" in sys.argv
COR_UNI = "Ⲡⲙⲓⲥⲓ ⲉⲃⲟⲗϧⲉⲛ Ⲫⲓⲱⲧ ϧⲁϫⲱⲟⲩ ⲛ̀ⲛⲓⲉⲱⲛ ⲧⲏⲣⲟⲩ"
COR_CS  = "Pmici ebolqen Viwt qajwou `nniewn tyrou"
UNI = re.compile(r'[\u2C80-\u2CFF\u03E2-\u03EF]')
def is_cs(s):  return bool(re.search(r'`[A-Za-z;:\[\]{}]', s)) and not UNI.search(s)
def is_cop(s): return bool(UNI.search(s)) or is_cs(s)
def repl(v):   return COR_UNI if UNI.search(v) else COR_CS

files = [p for p in glob.glob(ROOT+"/assets/data/**/*.json", recursive=True)
         + glob.glob(ROOT+"/includes/**/*.html", recursive=True)
         if re.search(r'150', open(p, encoding="utf-8", errors="replace").read())
         and re.search(r'kiahk|kiak', open(p, encoding="utf-8", errors="replace").read(), re.I)]
print("file con Salmo 150 + Kiahk:", [os.path.relpath(f, ROOT) for f in files])

def indent_of(raw):
    m = re.search(r'\n( *)"', raw)
    return len(m.group(1)) if m else 0

tot = 0
for p in files:
    raw = open(p, encoding="utf-8").read()
    if not p.endswith(".json"):
        print("  HTML da controllare a mano:", os.path.relpath(p, ROOT)); continue
    d = json.loads(raw)
    vals = []
    def collect(n):
        if isinstance(n, dict):   [collect(v) for v in n.values()]
        elif isinstance(n, list): [collect(v) for v in n]
        elif isinstance(n, str) and is_cop(n): vals.append(n)
    collect(d)
    cnt = Counter(vals)
    log = []
    def walk(n, key=None):
        global tot
        if isinstance(n, dict):
            for k, v in n.items():
                if isinstance(v, str):
                    if is_cop(v) and v not in (COR_UNI, COR_CS) and \
                       (re.search(r'rit|refrain|ritornello', str(k), re.I) or cnt[v] >= 2):
                        log.append((k, v, repl(v))); n[k] = repl(v); tot += 1
                else: walk(v, k)
        elif isinstance(n, list):
            for i, v in enumerate(n):
                if isinstance(v, str):
                    if is_cop(v) and v not in (COR_UNI, COR_CS) and cnt[v] >= 2:
                        log.append((f"[{i}]", v, repl(v))); n[i] = repl(v); tot += 1
                else: walk(v)
    walk(d)
    for k, old, new in log:
        print(f"\n{os.path.relpath(p, ROOT)} | {k}\n  VECCHIO: {old}\n  NUOVO  : {new}")
    if APPLY and log:
        with open(p, "w", encoding="utf-8") as f:
            f.write(json.dumps(d, ensure_ascii=False, indent=indent_of(raw)))
print(f"\n{'[APPLICATO]' if APPLY else '[ANTEPRIMA]'} ritornelli sostituiti: {tot}")