#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""aggiorna_titoli.py v2 — riempie gli ar_tit mancanti in indice.json E nei canti.
   Uso: python3 aggiorna_titoli.py [--dry-run]"""
import json, os, sys

D   = os.path.join(os.path.dirname(os.path.abspath(__file__)), "assets", "data", "tasbeha")
DRY = "--dry-run" in sys.argv

# titoli a livello CANTO: vanno scritti in indice.json (chiave=id) e nel file del canto
CANTO = {
 "lobsh-prima-lode":       "لبش الهوس الأول",
 "lobsh-seconda-lode":     "لبش الهوس الثاني",
 "psali-adam-quaresima":   "إبصالية آدام للصوم الأربعيني المقدس",
 "psali-watos-quaresima":  "إبصالية واطس للصوم الأربعيني المقدس",
}
# titoli a livello VOCE: solo nel file del canto
VOCE = {
 "dossologia-adam.json": {
   2: "ذكصولوجية باكر للسيدة العذراء: البخور المختار الذي لبتوليتك",
   3: "ذكصولوجية باكر لأجل الملائكة",
   4: "ذكصولوجية باكر لأجل الآباء الرسل",
   5: "ذكصولوجية باكر لأجل الشهداء",
   6: "ذكصولوجية لأجل القديسين",
   7: "ذكصولوجية من أجل الآباء والأنبياء"},
 "theotokia-domenica.json": {12: "الإنجيل من لوقا"},
}
# queste due voci ereditano l'arabo già presente nel titolo del canto
COPIA = {"commemorazione.json": [0], "introduzione-commemorazione.json": [0]}

def ok(v): return isinstance(v, str) and v.strip() != ""
def scrivi(p, d):
    if not DRY:
        open(p, "w", encoding="utf-8").write(json.dumps(d, ensure_ascii=False, indent=0))

tot = 0
# --- 1) indice.json: è quello che disegna le card della schermata iniziale ---
pi = os.path.join(D, "indice.json")
ind = json.load(open(pi, encoding="utf-8"))
for e in ind:
    v = CANTO.get(e.get("id"))
    if v and not ok(e.get("ar_tit")):
        e["ar_tit"] = v; tot += 1
        print(f"indice.json [{e['id']}] -> {v}")
scrivi(pi, ind)

# --- 2) file dei canti: titolo canto + titoli voce ---
for fn in sorted(set(list(CANTO) + [k.replace('.json','') for k in VOCE] + [k.replace('.json','') for k in COPIA])):
    p = os.path.join(D, fn + ".json")
    if not os.path.exists(p): print("manca", fn); continue
    d = json.load(open(p, encoding="utf-8")); n = 0
    if not ok(d.get("ar_tit")) and fn in CANTO:
        d["ar_tit"] = CANTO[fn]; n += 1; print(f"{fn} [canto] -> {CANTO[fn]}")
    for k, val in VOCE.get(fn + ".json", {}).items():
        if not ok(d["voci"][k].get("ar_tit")):
            d["voci"][k]["ar_tit"] = val; n += 1; print(f"{fn} [v{k}] -> {val}")
    for vi in COPIA.get(fn + ".json", []):
        if not ok(d["voci"][vi].get("ar_tit")) and ok(d.get("ar_tit")):
            d["voci"][vi]["ar_tit"] = d["ar_tit"]; n += 1
            print(f"{fn} [v{vi}] -> {d['ar_tit']} (copiato dal canto)")
    if n: scrivi(p, d); tot += n

print(f"\n{'[DRY-RUN] ' if DRY else ''}Titoli aggiornati: {tot}")