"""Invio delle 8:00: Mattutino, Messa e Sinassario agli iscritti del bot Telegram.

Gira su GitHub (workflow giornaliero.yml). Il token del bot resta qui, nei secret di GitHub:
il sito prepara solo i testi e la lista degli iscritti (bot/giornaliero.php).
Nei registri non si scrivono mai ID di chat o persone, solo numeri.
"""
import hashlib
import json
import os
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from datetime import datetime
from zoneinfo import ZoneInfo

SITO = os.environ.get("BOT_SITO_PROVA") or "https://tamaghidarchive.altervista.org/bot/giornaliero.php"
API = os.environ.get("BOT_API_PROVA") or "https://api.telegram.org"  # per le prove in locale
UA = "Mozilla/5.0 (compatible; TamaghidBot/1.0)"
TOKEN = os.environ.get("TELEGRAM_TOKEN", "")
OWNER = "".join(c for c in os.environ.get("TELEGRAM_OWNER_ID", "") if c.isdigit())
EVENTO = os.environ.get("GITHUB_EVENT_NAME", "")
SCELTA = os.environ.get("PROVA", "") if EVENTO == "workflow_dispatch" else ""
# Invio vero: dagli orari di GitHub, oppure avviato da cron-job.org alle 7:55 (scelta "tutti").
# Avvio a mano con "it" o "ar": invio di prova solo al proprietario.
INVIO_VERO = EVENTO == "schedule" or SCELTA == "tutti"
PROVA = SCELTA if SCELTA in ("it", "ar") else ""
if EVENTO == "workflow_dispatch" and not INVIO_VERO and not PROVA:
    print(f"Scelta sconosciuta: {SCELTA!r} (valgono it, ar, tutti). Niente da fare.")
    sys.exit(1)
ROMA = ZoneInfo("Europe/Rome")

if not TOKEN:
    print("Manca il secret TELEGRAM_TOKEN: niente da fare.")
    sys.exit(0)
CHIAVE = hashlib.sha256(("tamaghid-giornaliero:" + TOKEN).encode()).hexdigest()


def sito(azione, dati=None, extra=""):
    req = urllib.request.Request(SITO + "?azione=" + azione + extra,
                                 data=json.dumps(dati).encode() if dati is not None else None,
                                 headers={"X-Bot-Chiave": CHIAVE, "User-Agent": UA, "Content-Type": "application/json"})
    with urllib.request.urlopen(req, timeout=60) as r:
        return json.loads(r.read().decode("utf-8"))


def telegram(metodo, dati):
    """Ritorna (ok, codice_errore, descrizione, retry_after, risultato)."""
    req = urllib.request.Request(API + "/bot" + TOKEN + "/" + metodo,
                                 data=json.dumps(dati).encode(), headers={"Content-Type": "application/json"})
    try:
        with urllib.request.urlopen(req, timeout=30) as r:
            j = json.loads(r.read().decode("utf-8"))
            return True, 0, "", 0, j.get("result")
    except urllib.error.HTTPError as e:
        try:
            j = json.loads(e.read().decode("utf-8"))
        except Exception:
            j = {}
        return False, e.code, str(j.get("description", "")), int(j.get("parameters", {}).get("retry_after", 0) or 0), None
    except Exception as e:  # rete
        return False, -1, type(e).__name__, 0, None


# --- orario: le automazioni partono alle 7:50 e alle 8:30 di Roma (due orari UTC per l'ora legale/solare),
# più alcune di riserva in mattinata. GitHub a volte le fa partire con ore di ritardo o ne salta qualcuna
# (4 dicembre 2026: partite alle 15:06 e 16:11): se il giorno non è ancora stato inviato, si invia lo stesso
# e il ritardo si segna tra gli errori di /admin.
ora = datetime.now(ROMA)
ritardo = ""
if INVIO_VERO:
    print("Avviato da: " + ("orario di GitHub" if EVENTO == "schedule" else "richiesta esterna (cron-job.org) o a mano con «tutti»"))
    minuti = ora.hour * 60 + ora.minute
    if minuti < 7 * 60 + 40:
        print(f"Ora di Roma {ora:%H:%M}: troppo presto (è l'altro orario, per il cambio d'ora).")
        sys.exit(0)
    otto = ora.replace(hour=8, minute=0, second=0, microsecond=0)
    if ora < otto:
        attesa = (otto - ora).total_seconds()
        print(f"Aspetto le 8:00 ({int(attesa)} secondi).")
        time.sleep(attesa)
    elif minuti > 8 * 60 + 20:
        perche = "GitHub ha avviato l'automazione tardi" if EVENTO == "schedule" else "avviato da cron-job.org o a mano dopo le 8"
        ritardo = f"partito in ritardo alle {ora:%H:%M} ({perche})"
        print(f"Ora di Roma {ora:%H:%M}: {ritardo}. Si invia se non è già stato fatto.")

# --- testi e iscritti dal sito
extra = "&prova=" + PROVA if PROVA in ("it", "ar") else ""
d = sito("prepara", extra=extra)
if PROVA:
    if not OWNER:
        print("Manca il secret TELEGRAM_OWNER_ID: l'invio di prova va solo al proprietario.")
        sys.exit(1)
    destinatari = [{"chat": OWNER, "lang": PROVA}]
    print(f"Invio di PROVA al proprietario, lingua {PROVA}. Il giorno non viene segnato come inviato.")
else:
    if d.get("inviato"):
        print(f"Le letture del {d['data']} sono già state inviate.")
        sys.exit(0)
    destinatari = d.get("iscritti", [])
print(f"Data {d['data']}: {len(destinatari)} chat da raggiungere.")
for lingua, msgs in d.get("messaggi", {}).items():
    print(f"Messaggi preparati ({lingua}): {len(msgs)}")
    for i, m in enumerate(msgs):
        riga = m["text"].split("\n", 1)[0]
        print(f"  {i + 1}. {len(m['text'])} caratteri, pulsanti {len(m.get('tastiera') or [])}: {riga[:70]}")

rimuovi, errori = set(), []

# --- gruppi: vale solo se chi ha iscritto il gruppo ne è amministratore
validi = []
for x in destinatari:
    if not PROVA and str(x["chat"]).startswith("-"):
        ok, cod, desc, _, ris = telegram("getChatMember", {"chat_id": x["chat"], "user_id": x.get("da", 0)})
        if not ok or (ris or {}).get("status") not in ("creator", "administrator"):
            rimuovi.add(str(x["chat"]))
            continue
    validi.append(x)
if rimuovi:
    print(f"Gruppi tolti (chi li ha iscritti non è amministratore): {len(rimuovi)}")

# --- invio a turni: un messaggio per chat a ogni turno, almeno 1 secondo per turno (limiti di Telegram)
code = {str(x["chat"]): list(d["messaggi"].get(x["lang"], [])) for x in validi}
raggiunti = set()
inviati_n = 0
turno = 0
while any(code.values()):
    inizio = time.time()
    for chat, msgs in code.items():
        if not msgs:
            continue
        m = msgs.pop(0)
        dati = {"chat_id": chat, "text": m["text"], "parse_mode": "HTML", "link_preview_options": {"is_disabled": True}}
        if m.get("tastiera"):
            dati["reply_markup"] = {"inline_keyboard": m["tastiera"]}
        for tentativo in range(4):
            ok, cod, desc, attendi, _ = telegram("sendMessage", dati)
            if ok:
                raggiunti.add(chat)
                inviati_n += 1
                break
            if cod == 429 and attendi:
                time.sleep(attendi + 1)
                continue
            if cod == 403 or (cod == 400 and "chat not found" in desc.lower()):
                rimuovi.add(chat)  # ha bloccato il bot o la chat non esiste più
                code[chat] = []
            else:
                errori.append(f"turno {turno + 1}: {cod} {desc}"[:180])
            break
        time.sleep(0.05)
    turno += 1
    resto = 1.1 - (time.time() - inizio)
    if resto > 0 and any(code.values()):
        time.sleep(resto)

print(f"Raggiunte {len(raggiunti)} chat, messaggi inviati {inviati_n}, tolte {len(rimuovi)}, errori {len(errori)}.")
for e in errori[:10]:
    print("  errore:", e)

if not PROVA:
    if ritardo:
        errori.insert(0, ritardo)
    sito("fatto", {"data": d["data"], "inviati": len(raggiunti), "rimuovi": sorted(rimuovi), "errori": errori[:5]})
    print("Giorno segnato come inviato.")
