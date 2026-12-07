<?php
/* ======================================================
   Accesso all'area admin: password + blocco tentativi
   La password è salvata solo come impronta PBKDF2 in admin/data/password_hash.php
   (file creato dal proprietario con imposta_password.py, mai nel repository)
   ====================================================== */
ini_set('display_errors', 0);

session_name('tamaghid_admin');
session_set_cookie_params(['lifetime' => 0, 'path' => '/admin/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']);
session_start();

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

const MAX_TENTATIVI = 5;       // tentativi sbagliati consentiti...
const FINESTRA_BLOCCO = 900;   // ...ogni 15 minuti, per indirizzo IP

$FILE_TENTATIVI = __DIR__ . '/data/tentativi.php';

function leggi_tentativi($file) {
    if (!file_exists($file)) return [];
    $dati = @include $file;
    return is_array($dati) ? $dati : [];
}
function salva_tentativi($file, $dati) {
    file_put_contents($file, '<?php return ' . var_export($dati, true) . ';', LOCK_EX);
}

function verifica_password($password) {
    $cfg = @include __DIR__ . '/data/password_hash.php';
    if (!is_array($cfg) || empty($cfg['hash'])) return false;
    $calc = hash_pbkdf2('sha256', $password, hex2bin($cfg['salt']), (int)$cfg['iterazioni'], 64);
    return hash_equals($cfg['hash'], $calc);
}

if (isset($_GET['esci'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: /admin/');
    exit;
}

if (empty($_SESSION['admin_ok'])) {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'x';
    $ip = trim(explode(',', $ip)[0]);
    $chiave = hash('sha256', $ip);
    $tutti = leggi_tentativi($FILE_TENTATIVI);
    $ora = time();
    foreach ($tutti as $k => $lista) {
        $tutti[$k] = array_values(array_filter($lista, function ($t) use ($ora) { return $t > $ora - FINESTRA_BLOCCO; }));
        if (!$tutti[$k]) unset($tutti[$k]);
    }
    $bloccato = count($tutti[$chiave] ?? []) >= MAX_TENTATIVI;
    $errore = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
        if ($bloccato) {
            $errore = 'Troppi tentativi. Riprova tra 15 minuti.';
        } elseif (verifica_password((string)$_POST['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_ok'] = true;
            unset($tutti[$chiave]);
            salva_tentativi($FILE_TENTATIVI, $tutti);
            header('Location: ' . strtok($_SERVER['REQUEST_URI'], '#'));
            exit;
        } else {
            $tutti[$chiave][] = $ora;
            $errore = 'Password errata.';
            sleep(1);
        }
        salva_tentativi($FILE_TENTATIVI, $tutti);
    } elseif ($bloccato) {
        $errore = 'Troppi tentativi. Riprova tra 15 minuti.';
    }

    http_response_code(401);
    ?><!DOCTYPE html>
<html lang="it"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><title>Area riservata - Tamaghid Archive</title>
<style>
body{font-family:system-ui,-apple-system,Segoe UI,sans-serif;background:#EEF1F5;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0;padding:16px}
form{background:#fff;padding:32px;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,.12);width:100%;max-width:340px}
h1{font-size:1.4em;color:#0A1F33;margin-top:0}
input{width:100%;padding:10px;font-size:1em;margin:8px 0 16px;box-sizing:border-box;border:1px solid #bbb;border-radius:4px}
button{background:#0A1F33;color:#fff;border:0;padding:10px 18px;font-size:1em;border-radius:4px;cursor:pointer}
.err{color:#b00020;margin:0 0 12px}
</style></head><body>
<form method="post">
    <h1>Area riservata</h1>
    <?php if ($errore): ?><p class="err"><?= htmlspecialchars($errore) ?></p><?php endif; ?>
    <label for="password">Password</label>
    <input type="password" id="password" name="password" autocomplete="current-password" autofocus required>
    <button type="submit">Entra</button>
</form>
</body></html><?php
    exit;
}

// Da qui in poi l'accesso è riuscito: il browser del proprietario non viene contato
// nelle statistiche delle visite (cookie tecnico, letto da /conta.php)
setcookie('tamaghid_non_contare', '1', ['expires' => time() + 400 * 86400, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
