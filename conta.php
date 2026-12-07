<?php
/* Riceve dal browser la segnalazione "pagina vista" (script in includes/footer.php)
   e la registra nelle statistiche interne (/admin/). Non imposta cookie e non risponde nulla.

   ATTENZIONE, per chi fa manutenzione (anche Claude, da qualsiasi sessione o PC):
   NON mandare a questo file richieste di prova normali: verrebbero contate come visite vere.
   Per controllare le pagine del sito basta aprirle con curl (senza JavaScript il contatore
   non parte). Per provare il contatore usare la MODALITÀ PROVA con l'intestazione
   «X-Tamaghid-Prova: 1»: nulla viene salvato e la risposta JSON dice cosa sarebbe successo.
     curl -X POST -H 'X-Tamaghid-Prova: 1' -H 'Origin: https://tamaghidarchive.altervista.org' \
          -A 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130.0 Safari/537.36' \
          --data '{"p":"/library/saints.php","t":"Santi - Tamaghid Archive","r":""}' \
          https://tamaghidarchive.altervista.org/conta.php */
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit;
}
$prova = !empty($_SERVER['HTTP_X_TAMAGHID_PROVA']);
$scarta = function ($perche) use ($prova) {
    if ($prova) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['prova' => true, 'salvato' => false, 'scartata' => $perche], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    exit;
};
http_response_code($prova ? 200 : 204);

// solo dalle pagine del sito stesso
$sito = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin';
$origine = $_SERVER['HTTP_ORIGIN'] ?? 'https://tamaghidarchive.altervista.org';
if ($sito !== 'same-origin' || $origine !== 'https://tamaghidarchive.altervista.org') $scarta('arriva da un altro sito');

// il proprietario del sito non viene contato (cookie messo dalle pagine /admin/)
if (!empty($_COOKIE['tamaghid_non_contare'])) $scarta('browser del proprietario (cookie tamaghid_non_contare)');

// pagine caricate in anticipo dal browser, non viste davvero
if (stripos($_SERVER['HTTP_SEC_PURPOSE'] ?? $_SERVER['HTTP_PURPOSE'] ?? '', 'prefetch') !== false) $scarta('pagina caricata in anticipo (prefetch)');

try {
    require __DIR__ . '/includes/visite.php';
    $dati = json_decode((string)file_get_contents('php://input', false, null, 0, 2000), true);
    if ($prova) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['prova' => true, 'salvato' => false] + visite_anteprima($dati), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }
    require __DIR__ . '/includes/db.php';
    visite_ricevi($conn, $dati);
} catch (Throwable $e) {
    error_log('conta.php: ' . $e->getMessage());
}
