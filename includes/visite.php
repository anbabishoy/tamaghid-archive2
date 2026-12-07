<?php
/* ======================================================
   Statistiche interne delle visite (senza cookie per i visitatori)
   - l'indirizzo IP NON viene salvato: serve solo, al momento della visita,
     a ricavare il paese e un codice anonimo che cambia ogni giorno
   - il browser del proprietario non viene contato (cookie messo da /admin/)
   ====================================================== */

const VISITE_GIORNI_DETTAGLIO = 400;   // per quanti giorni si tengono le singole visite

function visite_dati_dir() {
    return __DIR__ . '/../admin/data';
}

function visite_crea_tabelle($conn) {
    $flag = visite_dati_dir() . '/visite_schema.php';
    if (file_exists($flag) && (int)(@include $flag) >= 1) {
        return;
    }
    $conn->query("
        CREATE TABLE IF NOT EXISTS visite (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            quando DATETIME NOT NULL,
            giorno DATE NOT NULL,
            ora TINYINT UNSIGNED NOT NULL,
            pagina VARCHAR(255) NOT NULL,
            titolo VARCHAR(200) NOT NULL DEFAULT '',
            visitatore CHAR(16) NOT NULL,
            paese CHAR(2) NOT NULL DEFAULT '',
            provenienza VARCHAR(100) NOT NULL DEFAULT '',
            dispositivo TINYINT UNSIGNED NOT NULL DEFAULT 0,
            browser VARCHAR(30) NOT NULL DEFAULT '',
            sistema VARCHAR(20) NOT NULL DEFAULT '',
            lingua CHAR(2) NOT NULL DEFAULT '',
            app TINYINT UNSIGNED NOT NULL DEFAULT 0,
            KEY k_giorno (giorno),
            KEY k_pagina (pagina(100))
        ) DEFAULT CHARSET=utf8mb4
    ");
    @file_put_contents($flag, '<?php return 1;', LOCK_EX);
}

// chiave segreta che cambia ogni giorno: i codici dei visitatori non si possono
// collegare tra giorni diversi né ricondurre all'indirizzo IP
function visite_chiave_del_giorno() {
    $file = visite_dati_dir() . '/chiave_visite.php';
    $oggi = date('Y-m-d');
    $dati = file_exists($file) ? @include $file : null;
    if (is_array($dati) && ($dati['giorno'] ?? '') === $oggi && !empty($dati['chiave'])) {
        return $dati['chiave'];
    }
    $nuova = ['giorno' => $oggi, 'chiave' => bin2hex(random_bytes(32))];
    @file_put_contents($file, '<?php return ' . var_export($nuova, true) . ';', LOCK_EX);
    $dati = @include $file;
    return (is_array($dati) && !empty($dati['chiave'])) ? $dati['chiave'] : $nuova['chiave'];
}

function visite_ip() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $pubblico = function ($x) {
        return filter_var($x, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    };
    if (!$pubblico($ip) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        foreach (array_reverse(array_map('trim', explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']))) as $x) {
            if ($pubblico($x)) return $x;
        }
    }
    return $ip;
}

/* Paese (codice ISO a 2 lettere) dall'IP: ricerca binaria nei file compatti
   admin/data/paesi_v4.bin e paesi_v6.bin (dati DB-IP Country Lite, CC BY 4.0) */
function visite_paese($ip) {
    $bin = @inet_pton($ip);
    if ($bin === false) return '';
    if (strlen($bin) === 16 && substr($bin, 0, 12) === "\0\0\0\0\0\0\0\0\0\0\xff\xff") {
        $bin = substr($bin, 12);
    }
    if (strlen($bin) === 4) {
        $file = visite_dati_dir() . '/paesi_v4.bin'; $lung = 4; $chiave = $bin;
    } else {
        $file = visite_dati_dir() . '/paesi_v6.bin'; $lung = 8; $chiave = substr($bin, 0, 8);
    }
    $rec = $lung + 2;
    $f = @fopen($file, 'rb');
    if (!$f) return '';
    $n = intdiv(filesize($file), $rec);
    $basso = 0; $alto = $n - 1; $paese = '';
    while ($basso <= $alto) {
        $mezzo = intdiv($basso + $alto, 2);
        fseek($f, $mezzo * $rec);
        $r = fread($f, $rec);
        if (strcmp(substr($r, 0, $lung), $chiave) <= 0) {
            $paese = substr($r, $lung, 2);
            $basso = $mezzo + 1;
        } else {
            $alto = $mezzo - 1;
        }
    }
    fclose($f);
    return ($paese === 'ZZ' || !preg_match('/^[A-Z]{2}$/', $paese)) ? '' : $paese;
}

function visite_e_un_robot($ua) {
    if ($ua === '' || strlen($ua) < 20) return true;
    return (bool)preg_match('~bot|crawl|spider|slurp|scrap|preview|headless|phantom|lighthouse|pingdom|monitor|curl|wget|python|java/|go-http|httpclient|facebookexternalhit|embedly~i', $ua);
}

// 0 = computer, 1 = telefono, 2 = tablet
function visite_dispositivo($ua) {
    if (preg_match('~iPad|Tablet|Kindle|Silk|PlayBook~i', $ua)) return 2;
    if (preg_match('~Mobi|iPhone|iPod|Android.*Mobile|Windows Phone|Opera Mini~i', $ua)) return 1;
    if (preg_match('~Android~i', $ua)) return 2;
    return 0;
}

function visite_browser($ua) {
    $elenco = [
        '~FBAN|FBAV|FB_IAB~' => 'App di Facebook', '~Instagram~' => 'App di Instagram',
        '~Edg(e|A|iOS)?/~' => 'Edge', '~OPR/|Opera~' => 'Opera', '~SamsungBrowser~' => 'Samsung Internet',
        '~Firefox|FxiOS~' => 'Firefox', '~CriOS|Chrome|Chromium~' => 'Chrome', '~Safari~' => 'Safari',
    ];
    foreach ($elenco as $re => $nome) if (preg_match($re, $ua)) return $nome;
    return 'Altro';
}

function visite_sistema($ua) {
    $elenco = [
        '~iPhone|iPod~' => 'iPhone', '~iPad~' => 'iPad', '~Android~' => 'Android', '~CrOS~' => 'ChromeOS',
        '~Windows~' => 'Windows', '~Macintosh|Mac OS X~' => 'Mac', '~Linux~' => 'Linux',
    ];
    foreach ($elenco as $re => $nome) if (preg_match($re, $ua)) return $nome;
    return 'Altro';
}

function visite_lingua() {
    $l = strtolower(substr(trim($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''), 0, 2));
    return preg_match('/^[a-z]{2}$/', $l) ? $l : '';
}

/* '' = navigazione dentro il sito, '(diretto)' = indirizzo scritto/preferiti/app,
   altrimenti un nome leggibile del sito di provenienza */
function visite_provenienza($referrer) {
    if ($referrer === '') return '(diretto)';
    if (strpos($referrer, 'android-app://com.google') === 0) return 'Google';
    $host = strtolower((string)parse_url($referrer, PHP_URL_HOST));
    if ($host === '') return '(diretto)';
    if ($host === 'tamaghidarchive.altervista.org') return '';
    $noti = [
        '~(^|\.)google\.~' => 'Google', '~(^|\.)bing\.com$~' => 'Bing', '~duckduckgo\.~' => 'DuckDuckGo',
        '~(^|\.)yahoo\.~' => 'Yahoo', '~ecosia\.~' => 'Ecosia', '~(^|\.)(facebook\.com|fb\.com|fb\.me)$~' => 'Facebook',
        '~instagram\.com$~' => 'Instagram', '~^(t\.co|(www\.)?twitter\.com|(www\.)?x\.com)$~' => 'X (Twitter)',
        '~(chatgpt\.com|openai\.com)$~' => 'ChatGPT', '~(^|\.)(whatsapp\.com|wa\.me)$~' => 'WhatsApp',
        '~(^|\.)telegram\.(org|me)$|^t\.me$~' => 'Telegram', '~(^|\.)youtube\.com$~' => 'YouTube',
        '~(^|\.)github\.com$~' => 'GitHub',
    ];
    foreach ($noti as $re => $nome) {
        if (preg_match($re, $host)) return $nome;
    }
    return substr(preg_replace('/^www\./', '', $host), 0, 100);
}

function visite_taglia($s, $max) {
    $s = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string)$s));
    return function_exists('mb_substr') ? mb_substr($s, 0, $max, 'UTF-8') : substr($s, 0, $max);
}

function visite_titolo_pulito($t) {
    return trim(preg_replace('/\s*-\s*Tamaghid Archive\s*$/u', '', (string)$t));
}

function visite_percorso($p) {
    $p = visite_taglia($p, 255);
    return ($p !== '' && $p[0] === '/' && strpos($p, '/admin') !== 0) ? $p : '';
}

/* Controlla una segnalazione e prepara la riga da salvare.
   Ritorna [riga, null] oppure [null, motivo dello scarto] */
function visite_prepara($d) {
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (visite_e_un_robot($ua)) return [null, 'programma automatico (robot)'];
    if (!is_array($d)) return [null, 'dati non validi'];
    $pagina = visite_percorso($d['p'] ?? '');
    if ($pagina === '') return [null, 'pagina non valida'];
    $ip = visite_ip();
    return [[
        'pagina'      => $pagina,
        'titolo'      => visite_taglia(visite_titolo_pulito($d['t'] ?? ''), 200),
        'paese'       => visite_paese($ip),
        'provenienza' => visite_provenienza(visite_taglia($d['r'] ?? '', 500)),
        'dispositivo' => visite_dispositivo($ua),
        'browser'     => visite_browser($ua),
        'sistema'     => visite_sistema($ua),
        'lingua'      => visite_lingua(),
        'app'         => !empty($d['a']) ? 1 : 0,
        'ip_ua'       => $ip . '|' . $ua,
    ], null];
}

function visite_ricevi($conn, $d) {
    [$r, $perche] = visite_prepara($d);
    if (!$r) return;
    visite_crea_tabelle($conn);
    $visitatore = substr(hash_hmac('sha256', $r['ip_ua'], visite_chiave_del_giorno()), 0, 16);
    $st = $conn->prepare("
        INSERT INTO visite (quando, giorno, ora, pagina, titolo, visitatore, paese, provenienza,
                            dispositivo, browser, sistema, lingua, app)
        VALUES (NOW(), CURDATE(), HOUR(NOW()), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    if (!$st) return;
    $st->bind_param(
        "sssssisssi",
        $r['pagina'], $r['titolo'], $visitatore, $r['paese'], $r['provenienza'],
        $r['dispositivo'], $r['browser'], $r['sistema'], $r['lingua'], $r['app']
    );
    $st->execute();
    $st->close();
    if (mt_rand(1, 200) === 1) {
        $conn->query("DELETE FROM visite WHERE giorno < CURDATE() - INTERVAL " . VISITE_GIORNI_DETTAGLIO . " DAY");
    }
}

// modalità prova: dice cosa verrebbe salvato, senza scrivere nulla
function visite_anteprima($d) {
    [$r, $perche] = visite_prepara($d);
    if (!$r) return ['scartata' => $perche];
    unset($r['ip_ua']);
    return ['verrebbe_salvato' => $r];
}
