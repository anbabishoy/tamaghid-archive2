# Tamaghid Archive

Codice del sito https://tamaghidarchive.altervista.org/ (PHP + MySQL su Altervista).

## Come proporre una modifica

Nessuna modifica va online direttamente: ogni proposta passa da una **Pull Request**
che il proprietario accetta o rifiuta.

### Dal browser (niente da installare)
1. Apri questo repository su github.com e premi il tasto **`.`** (punto):
   si apre un editor nel browser.
2. La prima volta GitHub ti chiede di creare un **fork** (una tua copia): accetta.
3. Modifica i file che vuoi.
4. Nella barra a sinistra apri l'icona **Source Control**, scrivi una breve descrizione
   e conferma (**Commit & Push**).
5. Torna sulla pagina del tuo fork e clicca **Contribute → Open pull request**.
   Descrivi cosa hai cambiato e perché.

### Dopo
- Se la proposta viene accettata (**Merge**), il sito si aggiorna da solo in circa un minuto.
- Se serve una correzione, riceverai un commento nella Pull Request: modifica gli stessi
  file nel tuo fork e la Pull Request si aggiorna.

## Cosa NON c'è in questo repository
- `includes/db.php` (password del database): esiste solo sul server.
  Il sito quindi non si può provare in locale con il database vero.
- I PDF (`assets/pdf/`) e le immagini del Messale (`assets/messale_img/`): troppo pesanti,
  restano solo online.
- I testi di Tamaghid, Santi e Dossologie stanno nel **database**, non nei file:
  per correggerli contatta il proprietario.

## Note tecniche
- Dopo modifiche a `sw.js` aumenta `VERSION`, altrimenti i telefoni tengono la versione vecchia.
- Dopo modifiche a `assets/css/style.css` aumenta `ASSET_V` in `includes/header.php`.
