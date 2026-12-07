"""Imposta (o cambia) la password dell'area /admin/ di Tamaghid Archive.

Uso:
  1. Crea sul Desktop un file di testo  password_admin_tamaghid.txt  con dentro solo la password.
  2. Esegui:  python3 imposta_password.py   (dalla cartella tamaghid_work)
Lo script calcola l'impronta PBKDF2 (la password non viene salvata da nessuna parte),
la carica sul sito via FTP (credenziali in ~/.netrc) e cancella il file di testo.
"""
import hashlib, os, secrets, subprocess, sys

DESKTOP = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..')
TXT = os.path.join(DESKTOP, 'password_admin_tamaghid.txt')
OUT = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'admin', 'data', 'password_hash.php')
FTP = 'ftp://ftp.tamaghidarchive.altervista.org/admin/data/password_hash.php'

if not os.path.exists(TXT):
    sys.exit('Manca il file ' + os.path.abspath(TXT))
pw = open(TXT, encoding='utf-8-sig').read().strip()
if len(pw) < 8:
    sys.exit('La password deve avere almeno 8 caratteri.')
salt = secrets.token_bytes(16)
it = 200000
h = hashlib.pbkdf2_hmac('sha256', pw.encode('utf-8'), salt, it, 32).hex()
os.makedirs(os.path.dirname(OUT), exist_ok=True)
open(OUT, 'w').write("<?php return ['salt' => '%s', 'iterazioni' => %d, 'hash' => '%s'];\n" % (salt.hex(), it, h))
r = subprocess.run(['curl', '-s', '-n', '--ftp-create-dirs', '-T', OUT, FTP])
if r.returncode != 0:
    sys.exit('Caricamento FTP non riuscito (il file locale e il .txt non sono stati cancellati).')
os.remove(TXT)
print('Password impostata e caricata. Il file di testo è stato cancellato.')
