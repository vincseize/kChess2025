<?php
// admin.php — Panel admin LOCAL de déploiement FTP (V1.8.2)
// Accessible uniquement depuis la machine de l'administrateur (localhost).
// Pose/retire le marqueur MAINTENANCE sur le serveur distant (page d'attente
// "site in release" affichée par kchess_maintenance_gate()), puis upload les
// fichiers sélectionnés selon la liste `sync` de config/ftp-config.json.

require_once __DIR__ . '/local-only.php';
require_once __DIR__ . '/config-loader.php';
$gameConfig = loadGameConfig();

if (!kchess_is_local()) {
    http_response_code(403);
    exit('403 — Panel réservé au localhost.');
}

// Déploiement réservé au poste local, sur Desktop (jamais depuis un mobile/tablette).
$isMobileUa = preg_match('/(android|iphone|ipad|ipod|blackberry|opera mini|windows phone|mobile)/i', $_SERVER['HTTP_USER_AGENT'] ?? '');
if ($isMobileUa) {
    http_response_code(403);
    exit('403 — Déploiement réservé à Desktop (accés depuis un appareil mobile refusé).');
}

// Anti-CSRF : un POST ne vient que du localhost lui-même.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $originHost = '';
    foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $key) {
        if (!empty($_SERVER[$key])) {
            $originHost = parse_url($_SERVER[$key], PHP_URL_HOST) ?? '';
            break;
        }
    }
    $originHost = strtolower((string)$originHost);
    if ($originHost !== '' && !in_array($originHost, ['localhost', '127.0.0.1', '[::1]'], true)) {
        http_response_code(403);
        exit('403 — Origine non autorisée.');
    }
}

$projectRoot = dirname(__DIR__);
$configPath = __DIR__ . '/config/ftp-config.json';
$examplePath = __DIR__ . '/config/ftp-config.example.json';

$ftpConfig = null;
$configError = null;
if (is_file($configPath)) {
    $ftpConfig = json_decode((string)file_get_contents($configPath), true);
    if (!is_array($ftpConfig)) {
        $configError = 'config/ftp-config.json est invalide (JSON illisible).';
    } elseif (empty($ftpConfig['host']) || empty($ftpConfig['user']) || !isset($ftpConfig['remote_root'])) {
        $configError = 'config/ftp-config.json est incomplet : host, user et remote_root sont requis.';
    }
} else {
    $configError = 'Créez config/ftp-config.json à partir de config/ftp-config.example.json.';
}

// ═══════════════════════════════════════════════════════════════
// Fonctions FTP
// ═══════════════════════════════════════════════════════════════

/** Liste les fichiers d'une entrée `sync` (chemins relatifs à la racine du projet). */
function sync_files(array $entry, string $root): array {
    $localBase = $root . '/' . trim($entry['local'], '/');
    if (!is_dir($localBase)) {
        return [];
    }
    $prefixLen = strlen($root . '/');
    $excludes = array_map(fn($e) => trim(str_replace('\\', '/', (string)$e), '/'), $entry['exclude'] ?? []);
    $out = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($localBase, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if (!$file->isFile()) continue;
        $path = str_replace('\\', '/', $file->getPathname());
        $rel = substr($path, $prefixLen);              // ex. php/app.php
        $relInEntry = substr($path, strlen($localBase) + 1); // ex. app.php
        $skip = false;
        foreach ($excludes as $ex) {
            if ($ex === '') continue;
            // `_tmp_*` : préfixe avec wildcard final
            if (str_ends_with($ex, '*') && str_starts_with($relInEntry, substr($ex, 0, -1))) {
                $skip = true;
                break;
            }
            if ($relInEntry === $ex || str_starts_with($relInEntry, $ex . '/')) {
                $skip = true;
                break;
            }
        }
        if ($skip) continue;
        $out[] = [
            'rel' => $rel,
            'rel_in_entry' => $relInEntry,
            'size' => $file->getSize(),
            'mtime' => $file->getMTime(),
        ];
    }
    usort($out, fn($a, $b) => strcmp($a['rel'], $b['rel']));
    return $out;
}

/** Chemin distant complet d'un fichier, selon son entrée `sync`. */
function remote_path_for(array $entry, string $relInEntry, array $cfg): string {
    return rtrim($cfg['remote_root'], '/') . '/'
        . trim($entry['remote'], '/') . ($entry['remote'] === '/' ? '' : '/')
        . $relInEntry;
}

/** État de progression de l'upload courant (fichier local, lu par ?ajax=progress). */
function write_deploy_progress(array $data): void {
    @file_put_contents(__DIR__ . '/cache/deploy-progress.json', json_encode($data, JSON_UNESCAPED_UNICODE));
}

/** Connexion FTP ; retourne [stream|null, message]. */
function ftp_connect_cfg(array $cfg): array {
    if (!function_exists('ftp_connect')) {
        return [null, "L'extension FTP de PHP est désactivée (ext/ftp)."];
    }
    $timeout = (int)($cfg['timeout'] ?? 20);
    $stream = !empty($cfg['ssl']) && function_exists('ftp_ssl_connect')
        ? @ftp_ssl_connect($cfg['host'], (int)($cfg['port'] ?? 21), $timeout)
        : @ftp_connect($cfg['host'], (int)($cfg['port'] ?? 21), $timeout);
    if (!$stream) {
        return [null, "Connexion impossible à {$cfg['host']}:" . ($cfg['port'] ?? 21) . '.'];
    }
    if (!@ftp_login($stream, (string)$cfg['user'], (string)($cfg['pass'] ?? ''))) {
        ftp_close($stream);
        return [null, 'Identifiants FTP refusés.'];
    }
    @ftp_pasv($stream, true);
    return [$stream, null];
}

/** Crée les dossiers distants manquants d'un chemin complet. */
function ftp_mkdir_recursive($stream, string $remoteFile): void {
    $dir = dirname($remoteFile);
    $segments = explode('/', trim($dir, '/'));
    $acc = '';
    foreach ($segments as $seg) {
        if ($seg === '') continue;
        $acc .= '/' . $seg;
        if (@ftp_chdir($stream, $acc)) {
            @ftp_chdir($stream, '/');
            continue;
        }
        @ftp_mkdir($stream, $acc);
    }
}

/**
 * Compare les fichiers locaux au serveur distant (une seule connexion).
 * Retourne [état maintenance|null, rel => 'absent'|'diff'|'same'].
 */
function ftp_remote_diff(array $cfg, array $allFiles): array {
    $marker = rtrim($cfg['remote_root'], '/') . '/' . ltrim((string)($cfg['maintenance_marker'] ?? 'MAINTENANCE'), '/');
    [$stream, $err] = ftp_connect_cfg($cfg);
    if ($err !== null) {
        return [null, null];
    }
    $maintenanceOn = @ftp_size($stream, $marker) !== -1;
    $entries = $cfg['sync'] ?? [];
    $index = [];
    foreach ($allFiles as $f) {
        $entry = $entries[$f['idx']] ?? null;
        if (!is_array($entry)) continue;
        $remote = remote_path_for($entry, $f['rel_in_entry'], $cfg);
        $rsize = @ftp_size($stream, $remote);
        if ($rsize === -1) {
            $index[$f['rel']] = 'absent';
            continue;
        }
        $rmtime = @ftp_mdtm($stream, $remote);
        $same = $rsize === $f['size'] && ($rmtime === false || $rmtime >= $f['mtime'] - 2);
        $index[$f['rel']] = $same ? 'same' : 'diff';
    }
    ftp_close($stream);
    return [$maintenanceOn, $index];
}

// ═══════════════════════════════════════════════════════════════
// Traitement des actions POST
// ═══════════════════════════════════════════════════════════════

$log = [];
$action = $_POST['action'] ?? '';
$hasConfig = is_array($ftpConfig) && $configError === null;

// Identifiants saisis dans le panneau → écrits dans config/ftp-config.json (fichier local, jamais versionné)
if ($action === 'save_credentials') {
    $user = trim((string)($_POST['cred_user'] ?? ''));
    $pass = (string)($_POST['cred_pass'] ?? '');
    $host = trim((string)($_POST['cred_host'] ?? ''));
    $port = (int)($_POST['cred_port'] ?? 0);
    $root = trim((string)($_POST['cred_root'] ?? ''));
    if ($user === '' || $pass === '' || $host === '' || $root === '') {
        $log[] = ['err', 'Hôte, identifiant, mot de passe et dossier distant sont requis.'];
    } else {
        // Base : config existante, sinon l'exemple fourni
        $cfg = is_array($ftpConfig) ? $ftpConfig : null;
        if ($cfg === null) {
            $example = json_decode((string)@file_get_contents($examplePath), true);
            $cfg = is_array($example) ? $example : [];
        }
        $cfg['host'] = $host;
        if ($port > 0) {
            $cfg['port'] = $port;
        }
        $cfg['user'] = $user;
        $cfg['pass'] = $pass;
        $cfg['remote_root'] = $root[0] === '/' ? $root : '/' . $root;
        if (file_put_contents($configPath, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n") === false) {
            $log[] = ['err', 'Écriture impossible de config/ftp-config.json.'];
        } else {
            $ftpConfig = $cfg;
            $configError = null;
            $hasConfig = true;
            $log[] = ['ok', 'Identifiants enregistrés dans config/ftp-config.json (fichier local, jamais versionné).'];
        }
    }
} elseif ($action !== '' && !$hasConfig) {
    $log[] = ['err', 'Configuration FTP absente ou invalide : action annulée.'];
} elseif ($action === 'test') {
    [$stream, $err] = ftp_connect_cfg($ftpConfig);
    if ($err !== null) {
        $log[] = ['err', $err];
    } else {
        $sysType = @ftp_systype($stream) ?: '?';
        $pwd = @ftp_pwd($stream) ?: '?';
        $marker = rtrim($ftpConfig['remote_root'], '/') . '/' . ltrim((string)($ftpConfig['maintenance_marker'] ?? 'MAINTENANCE'), '/');
        $log[] = ['ok', "Connexion OK — serveur $sysType, répertoire courant $pwd."];
        $log[] = ['info', 'Marqueur maintenance (' . $marker . ') : ' . (@ftp_size($stream, $marker) !== -1 ? 'ACTIF' : 'inactif') . '.'];
        ftp_close($stream);
    }
} elseif ($action === 'maintenance_on') {
    [$stream, $err] = ftp_connect_cfg($ftpConfig);
    if ($err !== null) {
        $log[] = ['err', $err];
    } else {
        $marker = rtrim($ftpConfig['remote_root'], '/') . '/' . ltrim((string)($ftpConfig['maintenance_marker'] ?? 'MAINTENANCE'), '/');
        $tmp = tempnam(sys_get_temp_dir(), 'kchess_maint');
        ftp_mkdir_recursive($stream, $marker);
        if (@ftp_put($stream, $marker, $tmp, FTP_BINARY)) {
            $log[] = ['ok', 'Page d’attente activée (marqueur posé) : ' . $marker];
        } else {
            $log[] = ['err', 'Impossible de poser le marqueur : ' . $marker];
        }
        unlink($tmp);
        ftp_close($stream);
    }
} elseif ($action === 'maintenance_off') {
    [$stream, $err] = ftp_connect_cfg($ftpConfig);
    if ($err !== null) {
        $log[] = ['err', $err];
    } else {
        $marker = rtrim($ftpConfig['remote_root'], '/') . '/' . ltrim((string)($ftpConfig['maintenance_marker'] ?? 'MAINTENANCE'), '/');
        if (@ftp_delete($stream, $marker)) {
            $log[] = ['ok', 'Page d’attente retirée (marqueur supprimé).'];
        } else {
            $log[] = ['info', 'Aucun marqueur à supprimer.'];
        }
        ftp_close($stream);
    }
} elseif ($action === 'upload') {
    set_time_limit(0);
    @ignore_user_abort(true);
    [$stream, $err] = ftp_connect_cfg($ftpConfig);
    if ($err !== null) {
        $log[] = ['err', $err];
    } else {
        $selected = $_POST['files'] ?? [];
        if (!is_array($selected) || $selected === []) {
            $log[] = ['err', 'Aucun fichier sélectionné.'];
        } else {
            $syncEntries = $ftpConfig['sync'] ?? [];
            $done = 0;
            $ko = 0;
            $bytes = 0;
            $prog = ['running' => true, 'total' => count($selected), 'done' => 0, 'ko' => 0, 'current' => '', 'started_at' => date('c')];
            write_deploy_progress($prog);
            foreach ($selected as $token) {
                $parts = explode('|', (string)$token, 3);
                if (count($parts) !== 3) continue;
                [$idx, $rel, $relInEntry] = $parts;
                $entry = $syncEntries[(int)$idx] ?? null;
                if ($entry === null) continue;
                $localFile = $projectRoot . '/' . $rel;
                // ★ V1.8.5 (audit L2) : le fichier local doit rester sous la racine du projet
                $realLocal = realpath($localFile);
                $realRoot = realpath($projectRoot);
                if ($realLocal === false || $realRoot === false || strpos($realLocal, $realRoot) !== 0) {
                    $log[] = ['err', "$rel : chemin local invalide."];
                    $ko++;
                    $prog['done']++; $prog['ko'] = $ko; $prog['current'] = $rel; write_deploy_progress($prog);
                    continue;
                }
                $localFile = $realLocal;
                $remoteFile = remote_path_for($entry, $relInEntry, $ftpConfig);
                if (!is_file($localFile)) {
                    $log[] = ['err', "$rel : introuvable en local."];
                    $ko++;
                    $prog['done']++; $prog['ko'] = $ko; $prog['current'] = $rel; write_deploy_progress($prog);
                    continue;
                }
                ftp_mkdir_recursive($stream, $remoteFile);
                if (@ftp_put($stream, $remoteFile, $localFile, FTP_BINARY)) {
                    $log[] = ['ok', "$rel → $remoteFile (" . number_format(filesize($localFile) / 1024, 1) . " Ko)"];
                    $done++;
                    $bytes += filesize($localFile);
                } else {
                    $log[] = ['err', "$rel → $remoteFile : ÉCHEC de l'upload."];
                    $ko++;
                }
                $prog['done']++; $prog['ko'] = $ko; $prog['current'] = $rel; write_deploy_progress($prog);
            }
            $prog['running'] = false; $prog['finished_at'] = date('c'); write_deploy_progress($prog);
            $log[] = [$ko > 0 ? 'err' : 'ok', "Terminé : $done fichier(s) envoyé(s), $ko échec(s), " . number_format($bytes / 1024, 1) . ' Ko transférés.'];
        }
        ftp_close($stream);
    }
}

// ═══════════════════════════════════════════════════════════════
// Construction de la liste des fichiers à synchroniser
// ═══════════════════════════════════════════════════════════════

$syncEntries = $hasConfig ? ($ftpConfig['sync'] ?? []) : [];
$allFiles = [];
foreach ($syncEntries as $idx => $entry) {
    foreach (sync_files(is_array($entry) ? $entry : ['local' => (string)$entry], $projectRoot) as $f) {
        $f['idx'] = $idx;
        $allFiles[] = $f;
    }
}
// ★ Comparaison locale ↔ distant en AJAX (?ajax=diff) : la page s'affiche
// immédiatement, la comparaison (un aller-retour FTP par fichier) tourne
// en arrière-plan avec un indicateur visible.
if (($_GET['ajax'] ?? '') === 'diff') {
    header('Content-Type: application/json; charset=utf-8');
    if (!$hasConfig || $allFiles === []) {
        echo json_encode(['ok' => false]);
    } else {
        [$on, $index] = ftp_remote_diff($ftpConfig, $allFiles);
        echo json_encode([
            'ok' => $index !== null,
            'maintenance_on' => $on,
            'diff' => $index ?? [],
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// ★ V1.8.5 : progression de l'upload courant (polling AJAX pendant le transfert)
if (($_GET['ajax'] ?? '') === 'progress') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $raw = @file_get_contents(__DIR__ . '/cache/deploy-progress.json');
    $data = $raw !== false ? json_decode((string)$raw, true) : null;
    echo json_encode(is_array($data) ? $data : ['running' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Panel admin — Déploiement FTP — CharlyChess</title>
    <link rel="icon" type="image/svg+xml" href="img/icon.svg">
    <link rel="alternate icon" type="image/png" href="img/favicon.png">
    <style>
        body { margin: 0; padding: 24px; background: #f4f5f7; color: #23272e; font-family: 'Segoe UI', system-ui, sans-serif; }
        h1 { font-size: 1.25rem; margin: 0 0 4px; }
        h2 { font-size: 1.05rem; margin: 28px 0 10px; }
        .subtitle { color: #6b7280; font-size: .9rem; margin: 0 0 20px; }
        .card { background: #fff; border: 1px solid #e2e4e9; border-radius: 14px; padding: 18px 20px; margin-bottom: 18px; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: .78rem; font-weight: 700; }
        .badge-on { background: #fdecea; color: #c0392b; }
        .badge-off { background: #e7f6ef; color: #1e8e5a; }
        .badge-unknown { background: #eef0f3; color: #6b7280; }
        .badge-absent { background: #fdecea; color: #c0392b; }
        .badge-diff { background: #fff3e0; color: #b26a00; }
        .same-details { margin-top: 10px; }
        .same-details summary { cursor: pointer; font-size: .82rem; color: #1e8e5a; font-weight: 600; }
        .same-details[open] summary { margin-bottom: 6px; }
        .same-details .row-same { opacity: .75; }
        #diffStatus { position: fixed; bottom: 18px; right: 18px; z-index: 10000; display: flex; align-items: center; gap: 10px; padding: 12px 18px; border-radius: 12px; background: #232733; color: #e8e6e3; font-size: .88rem; box-shadow: 0 10px 30px rgba(0,0,0,.35); }
        #diffStatus .spin, #uploadStatus .spin { width: 18px; height: 18px; flex: 0 0 auto; border-radius: 50%; border: 3px solid rgba(255,255,255,.2); border-top-color: #10B981; animation: spinspin 1s linear infinite; }
        @keyframes spinspin { to { transform: rotate(360deg); } }
        #uploadStatus .up-txt { display: flex; flex-direction: column; gap: 4px; min-width: 320px; }
        #uploadStatus .up-line2 { font-size: .78rem; opacity: .85; word-break: break-all; }
        #uploadStatus .bar { height: 6px; border-radius: 999px; background: rgba(255,255,255,.15); overflow: hidden; }
        #uploadStatus .bar-fill { height: 100%; width: 0%; background: #10B981; transition: width .4s ease; }
        button, .btn { font: inherit; padding: 8px 16px; border-radius: 8px; border: 1px solid #d3d7de; background: #fff; cursor: pointer; }
        button.primary { background: #10B981; border-color: #10B981; color: #fff; font-weight: 700; }
        button.danger { background: #fff; border-color: #e07b74; color: #c0392b; }
        button:hover { filter: brightness(.97); }
        table { width: 100%; border-collapse: collapse; font-size: .85rem; }
        th, td { text-align: left; padding: 5px 8px; border-bottom: 1px solid #eef0f3; }
        td.num { text-align: right; color: #6b7280; white-space: nowrap; }
        fieldset.sync { border: 1px solid #e2e4e9; border-radius: 10px; margin: 0 0 14px; padding: 10px 14px; }
        fieldset.sync legend { font-weight: 700; font-size: .85rem; padding: 0 6px; }
        pre.log { background: #1a1d24; color: #d7dade; border-radius: 10px; padding: 14px 16px; font-size: .82rem; max-height: 340px; overflow: auto; }
        pre.log .ok { color: #6ee7a8; }
        pre.log .err { color: #ff8f86; }
        pre.log .info { color: #8ab4f8; }
        .notice { background: #fff7e0; border: 1px solid #ecd9a0; border-radius: 10px; padding: 12px 16px; font-size: .9rem; }
        .toolbar { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        .hint { color: #6b7280; font-size: .8rem; margin-top: 6px; }
        .fields { display: flex; gap: 14px; flex-wrap: wrap; }
        .fields label { display: flex; flex-direction: column; gap: 4px; font-size: .8rem; color: #4b5563; }
        .fields input { font: inherit; padding: 7px 10px; border: 1px solid #d3d7de; border-radius: 8px; min-width: 160px; }
    </style>
</head>
<body>
    <h1>Panel admin — Déploiement FTP</h1>
    <p class="subtitle">CharlyChess — accessible uniquement en localhost, sur Desktop (V1.8.2)</p>

    <div class="card">
        <h2 style="margin-top:0;">Identifiants FTP (recharge du fichier local)</h2>
        <form method="post">
            <div class="fields">
                <label>Hôte FTP
                    <input type="text" name="cred_host" value="<?= e(is_array($ftpConfig) ? (string)($ftpConfig['host'] ?? '') : '') ?>" placeholder="149.232.211.119">
                </label>
                <label>Port
                    <input type="number" name="cred_port" value="<?= e((string)(is_array($ftpConfig) ? ($ftpConfig['port'] ?? 21) : 21)) ?>" min="1" max="65535">
                </label>
                <label>Dossier distant
                    <input type="text" name="cred_root" value="<?= e(is_array($ftpConfig) ? (string)($ftpConfig['remote_root'] ?? '/charlychess') : '/charlychess') ?>">
                </label>
                <label>Identifiant
                    <input type="text" name="cred_user" value="<?= e(is_array($ftpConfig) ? (string)($ftpConfig['user'] ?? '') : '') ?>" autocomplete="off">
                </label>
                <label>Mot de passe
                    <input type="password" name="cred_pass" value="<?= e(is_array($ftpConfig) ? (string)($ftpConfig['pass'] ?? '') : '') ?>" autocomplete="off">
                </label>
            </div>
            <div class="toolbar" style="margin-top:12px;">
                <button type="submit" name="action" value="save_credentials">Enregistrer les identifiants</button>
                <span class="hint">Écrit <code>php/config/ftp-config.json</code> — fichier local, jamais versionné (présent dans .gitignore).</span>
            </div>
        </form>
    </div>

    <?php if ($configError !== null): ?>
        <div class="notice"><?= e($configError) ?></div>
    <?php else: ?>
        <div class="card">
            <strong><?= e($ftpConfig['host']) ?><?= !empty($ftpConfig['ssl']) ? ' (FTPS)' : '' ?></strong>
            → <code><?= e($ftpConfig['remote_root']) ?></code>
            &nbsp;&nbsp;
            Page d'attente : <span id="maintenanceBadge" class="badge badge-unknown">vérification…</span>
            <div class="toolbar" style="margin-top:12px;">
                <form method="post" style="display:inline;"><button type="submit" name="action" value="test">Tester la connexion</button></form>
                <span id="btnMaintOn" style="display:inline;"><form method="post" style="display:inline;"><button type="submit" name="action" value="maintenance_on" class="danger">Mettre le site en attente</button></form></span>
                <span id="btnMaintOff" style="display:none;"><form method="post" style="display:inline;"><button type="submit" name="action" value="maintenance_off" class="primary">Retirer la page d'attente</button></form></span>
                <button type="submit" form="uploadForm" name="action" value="upload" class="primary" id="btnUpload" disabled title="Désactivé tant que la comparaison locale ↔ serveur n'est pas terminée">Uploader la sélection</button>
                <span class="hint" style="align-self:center;">Version <strong>v<?= e($gameConfig['version'] ?? '?') ?></strong></span>
            </div>
            <p class="hint">Séquence recommandée : mettre en attente → uploader → retirer l'attente.<br>
            Le marqueur MAINTENANCE, config/ftp-config*.json, _SANDBOX/, cache/ et results/ ne partent jamais.</p>
        </div>

        <form id="uploadForm" method="post" onsubmit="return uploadSubmit(this);">
            <h2 id="filesTitle">Fichiers à uploader (<<?= count($allFiles) ?>)</h2>
            <div class="toolbar" style="margin:8px 0;">
                <button type="button" id="btnCheckAll">Tout cocher</button>
                <button type="button" id="btnCheckNone">Tout décocher</button>
                <span class="hint" style="align-self:center;">Tout est coché par défaut ; après la comparaison, les fichiers identiques au serveur sont décochés et regroupés en bas.</span>
            </div>
            <?php foreach ($syncEntries as $idx => $entry): ?>
                <?php if (!is_array($entry)) continue; $files = sync_files($entry, $projectRoot); ?>
                <fieldset class="sync">
                    <legend><?= e($entry['local']) ?> → <?= e($ftpConfig['remote_root']) . e($entry['remote']) ?></legend>
                    <?php if ($files === []): ?>
                        <p class="hint">Aucun fichier (dossier absent ou tout exclu).</p>
                    <?php else: ?>
                    <table>
                        <?php foreach ($files as $f): ?>
                        <tr data-rel="<?= e($f['rel']) ?>">
                            <td style="width:26px;">
                                <input type="checkbox" id="f<?= $idx.'_'.md5($f['rel']) ?>" name="files[]" checked
                                       value="<?= $idx.'|'.e($f['rel']).'|'.e($f['rel_in_entry']) ?>">
                            </td>
                            <td><label for="f<?= $idx.'_'.md5($f['rel']) ?>"><?= e($f['rel']) ?></label></td>
                            <td class="num"><?= number_format($f['size'] / 1024, 1) ?> Ko</td>
                            <td class="num"><?= date('d/m H:i', $f['mtime']) ?></td>
                            <td class="num"><span class="badge badge-unknown">…</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                    <?php endif; ?>
                </fieldset>
            <?php endforeach; ?>
            <p class="hint">Les fichiers identiques au serveur sont décochés automatiquement après la comparaison (ligne repliée en bas de liste). Le bouton « Uploader la sélection » se trouve dans la barre du haut.</p>
        </form>
    <?php endif; ?>

    <?php if ($log !== []): ?>
        <h2>Journal</h2>
        <pre class="log"><?php foreach ($log as [$level, $line]): ?><span class="<?= e($level) ?>"><?= e($line) ?></span>
<?php endforeach; ?></pre>
    <?php endif; ?>

    <div id="diffStatus"><div class="spin"></div><span>Comparaison locale ↔ serveur en cours…</span></div>
    <script>
    (function () {
        const box = document.getElementById('diffStatus');
        fetch('admin.php?ajax=diff')
            .then(r => r.json())
            .then(data => {
                if (!data || data.ok !== true) return;

                // Badge + bouton maintenance
                const mb = document.getElementById('maintenanceBadge');
                if (mb) {
                    if (data.maintenance_on === true) {
                        mb.outerHTML = '<span id="maintenanceBadge" class="badge badge-on">ACTIVE</span>';
                        const on = document.getElementById('btnMaintOn'); if (on) on.style.display = 'none';
                        const off = document.getElementById('btnMaintOff'); if (off) off.style.display = '';
                    } else if (data.maintenance_on === false) {
                        mb.outerHTML = '<span id="maintenanceBadge" class="badge badge-off">inactive</span>';
                    } else {
                        mb.outerHTML = '<span id="maintenanceBadge" class="badge badge-unknown">serveur injoignable</span>';
                    }
                }

                // Boutons de coche global
                const btnAll = document.getElementById('btnCheckAll');
                const btnNone = document.getElementById('btnCheckNone');
                const allBoxes = () => Array.from(document.querySelectorAll('#uploadForm input[type=checkbox][name="files[]"]'));
                if (btnAll) btnAll.addEventListener('click', () => allBoxes().forEach(cb => { cb.checked = true; }));
                if (btnNone) btnNone.addEventListener('click', () => allBoxes().forEach(cb => { cb.checked = false; }));

                // Pré-cochage + onglet unique replié pour les identiques
                let sameCount = 0, diffCount = 0;
                const details = document.createElement('details');
                details.className = 'same-details';
                details.innerHTML = '<summary>Identiques — déjà à jour sur le serveur (<span id="sameCount">0</span>)</summary><table><tbody></tbody></table>';
                const sameBody = details.querySelector('tbody');

                document.querySelectorAll('tr[data-rel]').forEach(tr => {
                    const st = data.diff[tr.dataset.rel];
                    const badgeTd = tr.lastElementChild;
                    const cb = tr.querySelector('input[type=checkbox]');
                    if (st === 'same') {
                        sameCount++;
                        if (cb) cb.checked = false;
                        badgeTd.innerHTML = '<span class="badge badge-off">identique</span>';
                        sameBody.appendChild(tr);
                    } else if (st === 'diff' || st === 'absent') {
                        diffCount++;
                        if (cb) cb.checked = true;
                        badgeTd.innerHTML = st === 'absent'
                            ? '<span class="badge badge-absent">absent</span>'
                            : '<span class="badge badge-diff">différent</span>';
                    }
                });

                if (sameCount > 0) {
                    details.querySelector('#sameCount').textContent = sameCount;
                    const form = document.getElementById('uploadForm');
                    if (form) form.appendChild(details);
                }
                const h2 = document.getElementById('filesTitle');
                if (h2) h2.textContent = 'Fichiers à uploader (' + (sameCount + diffCount) + ') — ' + diffCount + ' pré-coché(s)';
            })
            .catch(() => {})
            .finally(() => {
                if (box) box.remove();
                const up = document.getElementById('btnUpload');
                if (up) { up.disabled = false; up.title = ''; }
            });

    function uploadSubmit(form) {
        if (!confirm('Uploader les fichiers cochés vers le serveur ? Aucun transfert automatique : vous choisissez chaque fichier.')) return false;
        const btn = document.getElementById('btnUpload');
        if (btn) btn.disabled = true;
        const box = document.createElement('div');
        box.id = 'uploadStatus';
        box.style.cssText = 'position:fixed;bottom:18px;right:18px;z-index:10000;display:flex;align-items:center;gap:10px;padding:12px 18px;border-radius:12px;background:#232733;color:#e8e6e3;font-size:.88rem;box-shadow:0 10px 30px rgba(0,0,0,.35);';
        box.innerHTML = '<div class="spin"></div><div class="up-txt">' +
            '<div class="up-line1">Upload en cours&hellip; vous pouvez laisser cette page ouverte.</div>' +
            '<div class="up-line2">&nbsp;</div>' +
            '<div class="bar"><div class="bar-fill"></div></div></div>';
        document.body.appendChild(box);
        const line2 = box.querySelector('.up-line2');
        const fill = box.querySelector('.bar-fill');

        // Progression : le serveur écrit cache/deploy-progress.json à chaque fichier
        const poll = setInterval(() => {
            fetch('admin.php?ajax=progress', { cache: 'no-store' })
                .then(r => r.json())
                .then(p => {
                    if (!p || p.running !== true) return;
                    const pct = p.total > 0 ? Math.round(100 * p.done / p.total) : 0;
                    line2.textContent = p.done + ' / ' + p.total + (p.current ? ' — ' + p.current : '');
                    fill.style.width = pct + '%';
                })
                .catch(() => {});
        }, 1200);

        // Upload en arrière-plan AJAX : la page ne se recharge plus, le journal est injecté à la fin
        fetch(location.href, { method: 'POST', body: new FormData(form) })
            .then(r => r.text())
            .then(html => {
                clearInterval(poll);
                fill.style.width = '100%';
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const h2 = Array.from(doc.querySelectorAll('h2')).find(x => x.textContent.trim() === 'Journal');
                const pre = doc.querySelector('pre.log');
                if (h2 && pre) {
                    document.body.appendChild(h2.cloneNode(true));
                    document.body.appendChild(pre.cloneNode(true));
                }
                fetch('admin.php?ajax=progress', { cache: 'no-store' })
                    .then(r => r.json())
                    .then(p => {
                        const ok = !p || p.ko === 0;
                        box.style.background = ok ? '#0f5132' : '#7f1d1d';
                        box.innerHTML = '<div class="up-txt"><div class="up-line1">' +
                            (ok ? 'Upload terminé' : 'Upload terminé avec échecs') +
                            (p && p.total ? ' — ' + p.done + ' / ' + p.total + ' fichier(s)' : '') +
                            '. Le journal est en bas de page.</div></div>';
                        setTimeout(() => box.remove(), 8000);
                    })
                    .catch(() => box.remove());
                const up = document.getElementById('btnUpload');
                if (up) up.disabled = false;
            })
            .catch(() => {
                clearInterval(poll);
                box.style.background = '#7f1d1d';
                box.innerHTML = '<div class="up-txt"><div class="up-line1">Erreur réseau pendant l\'upload — vérifiez la prod avant de relancer.</div></div>';
                setTimeout(() => box.remove(), 10000);
                const up = document.getElementById('btnUpload');
                if (up) up.disabled = false;
            });
        return false;
    }
    })();
    </script>
</body>
</html>
