<?php
// profile.php
require_once __DIR__ . '/config-loader.php';
require_once __DIR__ . '/local-only.php';
require_once __DIR__ . '/lang-flags.php';
if (function_exists('kchess_maintenance_gate')) { kchess_maintenance_gate(); }
$isLocal = kchess_is_local();
$config = loadGameConfig();
$currentLang = $config['current_lang'] ?? 'fr';
$translations = $config['lang'][$currentLang] ?? [];
$assetVersion = $version ?? getVersion();
// Dépôt d'install (APK) : chemin centralisé dans game-config.json (le site peut changer d'adresse)
$installCfg = is_array($config['install'] ?? null) ? $config['install'] : [];
$apkPath = $installCfg['apk_path'] ?? 'download/charlychess.apk';
$apkName = $installCfg['apk_download_name'] ?? 'CharlyChess.apk';
$apkVersion = (string)($installCfg['apk_version'] ?? ''); // version de l'APK publiée (≠ version du site)

// ═══════════════════════════════════════════════════════════════
// Éditeur des clubs + import FFE (V1.8.3) — LOCAL uniquement.
// Alimente php/config/clubs.json (fichier versionné, jamais uploadé).
// ═══════════════════════════════════════════════════════════════

function kchess_clubs_load(): array {
    $data = json_decode((string)@file_get_contents(__DIR__ . '/config/clubs.json'), true);
    return (is_array($data) && isset($data['clubs']) && is_array($data['clubs'])) ? $data : ['_aide' => '', 'clubs' => []];
}

function kchess_clubs_save(array $data): bool {
    return file_put_contents(__DIR__ . '/config/clubs.json', json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n") !== false;
}

function kchess_norm_txt(string $s): string {
    $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    $t = $t === false ? $s : $t;
    return strtolower(preg_replace('/[^a-z0-9]+/i', '', $t) ?? '');
}

function kchess_slug(string $s): string {
    $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    $t = $t === false ? $s : $t;
    $t = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $t) ?? '', '-'));
    return $t !== '' ? $t : 'club';
}

// "Nom, 1234567" | "Nom; 1234567" | "1234569" | lignes de CSV (, ; tab)
function kchess_parse_players(string $raw, bool $skipHeader): array {
    if (!mb_check_encoding($raw, 'UTF-8')) {
        $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252, ISO-8859-1, UTF-8');
    }
    $players = [];
    foreach (preg_split('/\r\n|\r|\n/', $raw) ?: [] as $i => $line) {
        if ($i === 0 && $skipHeader) continue;
        $line = trim($line);
        if ($line === '') continue;
        $name = '';
        $fide = '';
        foreach (preg_split('/[,;\t]/', $line) as $part) {
            $part = trim($part, " \t\"'");
            if ($part === '') continue;
            if (preg_match('/^\d{3,10}$/', $part)) {
                $fide = $fide === '' ? $part : $fide;
            } elseif ($name === '') {
                $name = $part;
            }
        }
        if ($name === '' && $fide === '') continue;
        $players[] = ['name' => $name !== '' ? $name : $fide, 'fide' => $fide];
    }
    return $players;
}

// FFE : la page bloque les bots sans User-Agent navigateur ; GET simple suffit
function kchess_ffe_fetch(string $url): ?string {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS, // ★ V1.8.5 : une redirection ne sort pas de HTTPS (audit L3)
        CURLOPT_TIMEOUT => 20,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36',
    ]);
    $out = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if ($code === 0 && stripos(curl_error($ch), 'SSL certificate') !== false) {
        // Repli : la config CA de XAMPP est souvent absente (outil local uniquement)
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        $out = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    }
    curl_close($ch);
    return ($code === 200 && is_string($out) && $out !== '') ? $out : null;
}

// Page "Liste des participants" : colonnes Nr / (vide) / Nom / Elo / Cat. / Fede / Ligue / Club
function kchess_ffe_parse_tournoi(string $html): array {
    $groups = [];
    if (!preg_match_all('/<tr[^>]*>(.*?)<\/tr>/s', $html, $rows)) return $groups;
    $nameCol = 2;
    $clubCol = 7;
    foreach ($rows[1] as $row) {
        if (!preg_match_all('/<t[dh][^>]*>(.*?)<\/t[dh]>/s', $row, $cs)) continue;
        $cells = array_map(
            fn($c) => html_entity_decode(trim(strip_tags($c)), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            $cs[1]
        );
        if (in_array('Nom', $cells, true) && in_array('Club', $cells, true)) {
            $nameCol = array_search('Nom', $cells, true);
            $clubCol = array_search('Club', $cells, true);
            continue;
        }
        if (count($cells) <= max($nameCol, $clubCol)) continue;
        $name = $cells[$nameCol];
        $club = $cells[$clubCol];
        if ($name === '' || $club === '' || strcasecmp($club, 'Club') === 0) continue;
        $groups[$club][] = ['name' => $name];
    }
    uksort($groups, 'strnatcasecmp');
    return $groups;
}

// V1.8.3 : recherche de clubs — POST simple (form classique) ClubNom sur ListeClubs.aspx
function kchess_ffe_post(string $url, array $fields): ?string {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($fields),
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36',
    ]);
    $out = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if ($code === 0 && stripos(curl_error($ch), 'SSL certificate') !== false) {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        $out = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    }
    curl_close($ch);
    return ($code === 200 && is_string($out) && $out !== '') ? $out : null;
}

// Résultat de recherche de clubs : colonnes Dep. / Commune / Club + lien FicheClub.aspx?Ref=n
function kchess_ffe_parse_clubs_list(string $html): array {
    $clubs = [];
    if (!preg_match_all('/<tr[^>]*>(.*?)<\/tr>/s', $html, $rows)) return $clubs;
    foreach ($rows[1] as $row) {
        if (!preg_match_all('/<t[dh][^>]*>(.*?)<\/t[dh]>/s', $row, $cs)) continue;
        $cells = array_map(
            fn($c) => html_entity_decode(trim(strip_tags($c)), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            $cs[1]
        );
        if (count($cells) < 3 || in_array('Club', $cells, true)) continue;
        if (preg_match('/FicheClub\.aspx\?Ref=(\d+)/', $row, $m)) {
            $clubs[(int)$m[1]] = [
                'ref' => (int)$m[1],
                'name' => $cells[2],
                'commune' => $cells[1],
                'dep' => $cells[0],
            ];
        }
    }
    return $clubs;
}

// Effectif d'un club : colonnes NrFFE / Nom et Prénom / Af. / ... (NrFFE = lettre + 5 chiffres)
function kchess_ffe_parse_members(string $html): array {
    $players = [];
    if (!preg_match_all('/<tr[^>]*>(.*?)<\/tr>/s', $html, $rows)) return $players;
    foreach ($rows[1] as $row) {
        if (!preg_match_all('/<t[dh][^>]*>(.*?)<\/t[dh]>/s', $row, $cs)) continue;
        $cells = array_map(
            fn($c) => html_entity_decode(trim(strip_tags($c)), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            $cs[1]
        );
        if (count($cells) < 2 || ($cells[0] ?? '') === 'NrFFE') continue;
        $ffe = $cells[0];
        $name = $cells[1];
        if ($name === '' || !preg_match('/^[A-Z][0-9]{5}$/', $ffe)) continue;
        $players[] = ['name' => $name, 'ffe' => $ffe];
    }
    return $players;
}

// Ajoute (ou retrouve) un club dans $data puis fusionne les joueurs (par nom normalisé).
// Renvoie le nombre de nouveaux joueurs ajoutés.
function kchess_clubs_upsert_players(array &$data, string $clubName, array $players, string $country): int {
    $key = kchess_norm_txt($clubName);
    $club = null;
    foreach ($data['clubs'] as &$c) {
        if (kchess_norm_txt((string)($c['name'] ?? '')) === $key) { $club = &$c; break; }
    }
    unset($c);
    if ($club === null) {
        $id = kchess_slug($clubName);
        $ids = array_column($data['clubs'], 'id');
        $n = 2;
        while (in_array($id, $ids, true)) { $id .= '-' . $n++; }
        $data['clubs'][] = ['id' => $id, 'name' => $clubName, 'country' => $country, 'city' => '', 'players' => []];
        $club = &$data['clubs'][array_key_last($data['clubs'])];
    }
    $existing = [];
    foreach (($club['players'] ?? []) as $p) {
        $existing[kchess_norm_txt((string)($p['name'] ?? ''))] = $p;
    }
    $added = 0;
    foreach ($players as $p) {
        $k = kchess_norm_txt((string)($p['name'] ?? ''));
        if (!isset($existing[$k])) $added++;
        $existing[$k] = array_merge($p, $existing[$k] ?? []);
    }
    $club['players'] = array_values($existing);
    unset($club);
    return $added;
}

$clubsNotice = '';
$clubsError = '';
$ffeGroups = null;
$ffeClubList = null;

if ($isLocal && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Anti-CSRF : le POST vient du localhost lui-même
    $originHost = '';
    foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $key) {
        if (!empty($_SERVER[$key])) {
            $originHost = parse_url($_SERVER[$key], PHP_URL_HOST) ?? '';
            break;
        }
    }
    $localHosts = ['localhost', '127.0.0.1', '::1', '[::1]'];
    if ($originHost !== '' && !in_array(strtolower($originHost), $localHosts, true)) {
        $clubsError = 'Requête refusée (origine non locale).';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'clubs_editor_save') {
            $data = kchess_clubs_load();
            $clubId = trim((string)($_POST['club_id'] ?? ''));
            $players = kchess_parse_players((string)($_POST['players_raw'] ?? ''), !empty($_POST['clubs_skip_header']));
            $mode = ($_POST['clubs_mode'] ?? 'merge') === 'replace' ? 'replace' : 'merge';
            $club = null;
            foreach ($data['clubs'] as &$c) {
                if ((string)($c['id'] ?? '') === $clubId) { $club = &$c; break; }
            }
            unset($c);
            if ($club === null) {
                $clubsError = "Club « $clubId » introuvable.";
            } elseif ($players === []) {
                $clubsError = 'Aucune ligne exploitable (format : Nom, code FIDE).';
            } else {
                if ($mode === 'replace') {
                    $club['players'] = $players;
                } else {
                    $byFide = [];
                    $noFide = [];
                    foreach (($club['players'] ?? []) as $p) {
                        if (!empty($p['fide'])) $byFide[(string)$p['fide']] = $p; else $noFide[] = $p;
                    }
                    foreach ($players as $p) {
                        if ($p['fide'] !== '') $byFide[$p['fide']] = $p; else $noFide[] = $p;
                    }
                    $club['players'] = array_merge($noFide, array_values($byFide));
                }
                if (kchess_clubs_save($data)) {
                    $clubsNotice = 'Club « ' . ($club['name'] ?? $clubId) . ' » : ' . count($club['players']) . ' joueur(s) enregistré(s).';
                } else {
                    $clubsError = 'Écriture impossible de config/clubs.json.';
                }
            }
            unset($club);
        } elseif ($action === 'clubs_ffe_import') {
            $url = trim((string)($_POST['ffe_url'] ?? ''));
            if ($url === '' || !preg_match('#^https?://(www\.)?echecs\.asso\.fr/#i', $url)) {
                $clubsError = 'URL invalide : attendu une page echecs.asso.fr (liste des participants).';
            } else {
                $html = kchess_ffe_fetch($url);
                if ($html === null) {
                    $clubsError = 'Page FFE inaccessible (site bloqué ou URL sans tableau de participants).';
                } else {
                    $ffeGroups = kchess_ffe_parse_tournoi($html);
                    if ($ffeGroups === []) {
                        $ffeGroups = null;
                        $clubsError = 'Aucun participant trouvé sur cette page (vérifie que c’est la liste des participants, Action=Ls).';
                    }
                }
            }
        } elseif ($action === 'clubs_ffe_save') {
            $payload = json_decode((string)($_POST['ffe_payload'] ?? ''), true);
            $selected = is_array($_POST['ffe_clubs'] ?? null) ? $_POST['ffe_clubs'] : [];
            $country = strtoupper(trim((string)($_POST['ffe_country'] ?? 'FRA')));
            if (!preg_match('/^[A-Z]{3}$/', $country)) $country = 'FRA';
            if (!is_array($payload) || $selected === []) {
                $clubsError = 'Aucun club coché.';
            } else {
                $data = kchess_clubs_load();
                $clubsBefore = count($data['clubs']);
                $addedPlayers = 0;
                foreach ($selected as $clubName) {
                    $players = is_array($payload[(string)$clubName] ?? null) ? $payload[$clubName] : [];
                    if ($players === []) continue;
                    $addedPlayers += kchess_clubs_upsert_players($data, (string)$clubName, $players, $country);
                }
                $addedClubs = count($data['clubs']) - $clubsBefore;
                if (kchess_clubs_save($data)) {
                    $clubsNotice = "Profil FFE importé : $addedClubs nouveau(x) club(s), $addedPlayers nouveau(x) joueur(s).";
                } else {
                    $clubsError = 'Écriture impossible de config/clubs.json.';
                }
            }
        } elseif ($action === 'clubs_ffe_club_search') {
            $clubName = trim((string)($_POST['ffe_club_name'] ?? ''));
            if (mb_strlen($clubName) < 3) {
                $clubsError = 'Indiquez le nom du club (au moins 3 caractères).';
            } else {
                $html = kchess_ffe_post('https://www.echecs.asso.fr/ListeClubs.aspx?Action=CLUB', ['ClubNom' => $clubName]);
                if ($html === null) {
                    $clubsError = 'Recherche FFE inaccessible (echecs.asso.fr).';
                } else {
                    $found = kchess_ffe_parse_clubs_list($html);
                    if ($found === []) {
                        $ffeClubList = null;
                        $clubsError = 'Aucun club trouvé pour « ' . $clubName . ' ».';
                    } else {
                        $ffeClubList = $found;
                    }
                }
            }
        } elseif ($action === 'clubs_ffe_club_save') {
            $ref = (int)($_POST['ffe_club_ref'] ?? 0);
            $names = is_array($_POST['ffe_club_names'] ?? null) ? $_POST['ffe_club_names'] : [];
            $clubName = trim((string)($names[(string)$ref] ?? ''));
            if ($ref <= 0 || $clubName === '') {
                $clubsError = 'Sélection de club invalide.';
            } else {
                $html = kchess_ffe_fetch('https://www.echecs.asso.fr/ListeJoueurs.aspx?Action=JOUEURCLUBREF&ClubRef=' . $ref . '&JrTri=Nom');
                if ($html === null) {
                    $clubsError = 'Liste des membres inaccessible (echecs.asso.fr).';
                } else {
                    $players = kchess_ffe_parse_members($html);
                    if ($players === []) {
                        $clubsError = 'Aucun licencié trouvé pour ce club.';
                    } else {
                        $data = kchess_clubs_load();
                        $added = kchess_clubs_upsert_players($data, $clubName, $players, 'FRA');
                        if (kchess_clubs_save($data)) {
                            $clubsNotice = 'Club « ' . $clubName . ' » : ' . count($players) . ' licencié(s) FFE, ' . $added . ' nouveau(x) joueur(s) enregistré(s).';
                        } else {
                            $clubsError = 'Écriture impossible de config/clubs.json.';
                        }
                    }
                }
            }
        }
    }
}

// ★ V1.8.1 : flags + noms depuis lang_meta (centralisé dans game-config.json)
$langFlags = [];
$langNames = [];
foreach ($config['lang_meta'] ?? [] as $code => $meta) {
    $langFlags[$code] = $meta['flag'] ?? '';
    $langNames[$code] = $meta['name'] ?? strtoupper($code);
}
?>
<?php
// Accès direct à profile.php : on ajoute la page HTML autour (comme le fait index.php pour newGame.php)
$profileStandalone = (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'profile.php');
if ($profileStandalone):
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($config['current_lang'] ?? 'fr'); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?php echo htmlspecialchars(($translations['profile'] ?? 'Profil') . ' - ' . ($config['app_name'] ?? 'CharlyChess')); ?></title>
    <meta name="robots" content="noindex, follow">
    <link rel="icon" type="image/svg+xml" href="img/icon.svg">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" sizes="180x180" href="img/icon-180x180.png">
    <meta name="apple-mobile-web-app-title" content="<?php echo htmlspecialchars($config['app_name'] ?? 'CharlyChess'); ?>">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap-icons.css">
    <style>
        html, body { min-height: 100%; margin: 0; padding: 0; background: var(--site-background, #0B2024); }
    </style>
</head>
<body>
<?php endif; ?>

<link rel="stylesheet" href="css/kchess/newGame.css?v=<?php echo htmlspecialchars((string)$assetVersion); ?>">
<link rel="stylesheet" href="css/kchess/variables.css?v=<?php echo htmlspecialchars((string)$assetVersion); ?>">
<link rel="stylesheet" href="css/kchess/profile.css?v=<?php echo htmlspecialchars((string)$assetVersion); ?>">
<style>
    :root { <?php echo getThemeCssVariables($config); ?> }
    <?php echo kchess_flag_css(); ?>
</style>

<nav class="home-navbar" aria-label="Navigation principale">
    <a href="index.php" class="home-navbar-brand">
        <i class="bi bi-chess-queen" aria-hidden="true"></i>
        <span><?php echo htmlspecialchars($config['app_name'] ?? 'CharlyChess'); ?></span>
        <small class="home-navbar-version" title="Version"><?php echo htmlspecialchars('v' . ($config['version'] ?? '')); ?></small>
    </a>

    <div class="home-navbar-right">
        <a href="infos.php"
           class="home-navbar-info"
           aria-label="<?php echo htmlspecialchars($translations['infos_link_aria'] ?? 'Informations'); ?>"
           title="<?php echo htmlspecialchars($translations['infos_link_aria'] ?? 'Informations'); ?>">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
        </a>

        <a href="profile.php"
           class="home-navbar-profile is-active"
           id="profileTrigger"
           aria-label="<?php echo htmlspecialchars($translations['profile'] ?? 'Profil'); ?>"
           title="<?php echo htmlspecialchars($translations['profile'] ?? 'Profil'); ?>">
            <i class="bi bi-person-circle" aria-hidden="true"></i>
        </a>

        <div class="home-navbar-lang" id="homeLangPicker">
            <button type="button"
                    class="home-navbar-lang-btn"
                    id="langTrigger"
                    aria-haspopup="listbox"
                    aria-expanded="false"
                    aria-controls="langDropdown"
                    title="<?php echo htmlspecialchars($langNames[$currentLang] ?? 'Langue'); ?>">
                <span class="lang-flag"><?php echo kchess_flag_html($currentLang, $config['lang_meta'][$currentLang] ?? []); ?></span>
                <i class="bi bi-chevron-down" aria-hidden="true"></i>
            </button>

            <ul class="home-navbar-lang-dropdown"
                id="langDropdown"
                role="listbox"
                aria-label="<?php echo htmlspecialchars($translations['language'] ?? 'Langue'); ?>"
                hidden>
                <?php foreach ($config['lang'] as $langCode => $langData): ?>
                    <li role="option" aria-selected="<?php echo $currentLang === $langCode ? 'true' : 'false'; ?>">
                        <a href="?<?php
                            $q = $_GET;
                            $q['lang'] = $langCode;
                            echo htmlspecialchars(http_build_query($q));
                        ?>"
                           class="home-navbar-lang-item <?php echo $currentLang === $langCode ? 'is-active' : ''; ?>"
                           data-lang="<?php echo htmlspecialchars($langCode); ?>"
                           title="<?php echo htmlspecialchars($langNames[$langCode] ?? strtoupper($langCode)); ?>"
                           aria-label="<?php echo htmlspecialchars($langNames[$langCode] ?? strtoupper($langCode)); ?>">
                            <span class="lang-flag"><?php echo kchess_flag_html($langCode, $config['lang_meta'][$langCode] ?? []); ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="new-game-overlay">
    <main class="new-game-layout profile-layout">

        <section class="new-game-intro profile-intro" aria-labelledby="profile-title">
            <div class="hero-copy">
                <p class="hero-kicker">La Dame de Bellefontaine<br>App Chess Club training</p>
                <h1 id="profile-title">
                    <?php echo htmlspecialchars($translations['profile_title_first'] ?? 'Votre profil,'); ?><br>
                    <span><?php echo htmlspecialchars($translations['profile_title_second'] ?? 'votre progression.'); ?></span>
                </h1>
                <p class="hero-description">
                    <?php echo htmlspecialchars($translations['profile_subtitle'] ?? 'Recherchez un joueur, consultez vos levels, réinitialisez votre progression.'); ?>
                </p>
            </div>

            <div class="board-preview-group profile-board-preview">
                <p class="profile-game-caption">
                    <span class="profile-game-name" id="profileGameTitle"></span>
                    <span class="game-year" id="profileGameYear"></span>
                </p>
                <div class="profile-board" id="profileBoard" role="img"
                     aria-label="<?php echo htmlspecialchars($translations['profile_preview_alt'] ?? 'Partie d\'échecs'); ?>"></div>
                <p class="profile-game-players" id="profileGamePlayers"></p>

                <button type="button" class="home-feature-btn profile-zoom-btn" id="profileBoardZoom">
                    <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    <span><?php echo htmlspecialchars($translations['pf_zoom'] ?? 'Voir en grand'); ?></span>
                </button>

                <h2 class="profile-games-title"><?php echo htmlspecialchars($translations['pf_other_games'] ?? 'Autres parties'); ?></h2>
                <ul class="profile-games-list" id="profileGamesList" role="list"></ul>
<?php if ($isLocal): ?>
                <button type="button" class="home-feature-btn profile-add-game-btn" id="profileAddGame">
                    <i class="bi bi-plus-circle" aria-hidden="true"></i>
                    <span><?php echo htmlspecialchars($translations['pf_add_game'] ?? 'Ajouter une partie'); ?></span>
                </button>
<?php endif; ?>
            </div>

        </section>

        <section class="new-game-content profile-content" aria-label="<?php echo htmlspecialchars($translations['profile'] ?? 'Profil'); ?>">

            <div class="profile-search" role="search">
                <div class="profile-mode" role="group" aria-label="<?php echo htmlspecialchars($translations['pf_search_by'] ?? 'Rechercher par'); ?>">
                    <button type="button" class="profile-mode-btn is-active" data-mode="player" aria-pressed="true">
                        <i class="bi bi-person" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars($translations['pf_mode_player'] ?? 'Joueur'); ?></span>
                    </button>
                    <button type="button" class="profile-mode-btn" data-mode="club" aria-pressed="false">
                        <i class="bi bi-people" aria-hidden="true"></i>
                        <span><?php echo htmlspecialchars($translations['pf_mode_club'] ?? 'Club'); ?></span>
                    </button>
                </div>
                <div class="profile-mode profile-club-countries" id="profileClubCountries" role="group"
                     aria-label="<?php echo htmlspecialchars($translations['pf_country_label'] ?? 'Pays'); ?>"
                     hidden>
                    <button type="button" class="profile-country-btn is-active" data-country="all" aria-pressed="true">
                        <?php echo htmlspecialchars($translations['pf_country_all'] ?? 'Tous'); ?>
                    </button>
                    <button type="button" class="profile-country-btn" data-country="FRA" aria-pressed="false">
                        <?php echo htmlspecialchars($translations['pf_country_fra'] ?? 'France'); ?>
                    </button>
                    <button type="button" class="profile-country-btn" data-country="ENG" aria-pressed="false">
                        <?php echo htmlspecialchars($translations['pf_country_eng'] ?? 'England'); ?>
                    </button>
                    <button type="button" class="profile-country-btn" data-country="ESP" aria-pressed="false">
                        <?php echo htmlspecialchars($translations['pf_country_esp'] ?? 'España'); ?>
                    </button>
                    <button type="button" class="profile-country-btn" data-country="GER" aria-pressed="false">
                        <?php echo htmlspecialchars($translations['pf_country_ger'] ?? 'Deutschland'); ?>
                    </button>
                </div>
                <label for="profileSearchInput" class="section-title profile-search-label">
                    <?php echo htmlspecialchars($translations['profile_search_label'] ?? 'Nom, prénom ou code FIDE'); ?>
                </label>
                <div class="profile-search-field">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search"
                           id="profileSearchInput"
                           class="profile-search-input"
                           placeholder="<?php echo htmlspecialchars($translations['profile_search_placeholder'] ?? 'Ex. : Dupont, Marie, 1234567'); ?>"
                           autocomplete="off"
                           spellcheck="false">
                    <button type="button"
                            class="profile-search-clear"
                            id="profileSearchClear"
                            aria-label="<?php echo htmlspecialchars($translations['clear'] ?? 'Effacer'); ?>"
                            hidden>
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="profile-search-btn" id="profileSearchBtn">
                        <?php echo htmlspecialchars($translations['profile_search_btn'] ?? 'Rechercher'); ?>
                    </button>
                </div>
                <p class="profile-search-hint">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <?php echo htmlspecialchars($translations['profile_search_hint'] ?? 'Entrez un code FIDE (chiffres) ou un nom, puis Entrée.'); ?>
                </p>
            </div>

            <div class="profile-history" id="profileHistory" hidden></div>

            <p class="profile-search-adv">
                <a href="https://ratings.fide.com/advanced_search.phtml" target="_blank" rel="noopener noreferrer">
                    <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                    <?php echo htmlspecialchars($translations['fide_advanced'] ?? 'Recherche avancée sur ratings.fide.com'); ?>
                </a>
            </p>

            <div class="profile-fide" id="profileFide" aria-live="polite" hidden></div>

            <?php if ($isLocal): ?>
            <section class="clubs-local" aria-labelledby="clubs-local-title">
                <h2 id="clubs-local-title">
                    <i class="bi bi-people-fill" aria-hidden="true"></i>
                    Clubs — édition locale
                </h2>
                <?php if ($clubsNotice !== ''): ?>
                    <p class="clubs-local-msg is-ok"><?php echo htmlspecialchars($clubsNotice); ?></p>
                <?php elseif ($clubsError !== ''): ?>
                    <p class="clubs-local-msg is-err"><?php echo htmlspecialchars($clubsError); ?></p>
                <?php endif; ?>

                <div class="clubs-local-grid">
                    <form class="clubs-local-card" method="post" action="profile.php">
                        <input type="hidden" name="action" value="clubs_editor_save">
                        <h3>Éditeur des clubs</h3>
                        <label class="clubs-local-field">
                            <span>Club à alimenter</span>
                            <select name="club_id">
                                <?php foreach (kchess_clubs_load()['clubs'] as $c): ?>
                                    <option value="<?php echo htmlspecialchars((string)($c['id'] ?? '')); ?>">
                                        <?php echo htmlspecialchars((string)($c['name'] ?? $c['id'] ?? '')); ?>
                                        (<?php echo count($c['players'] ?? []); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="clubs-local-field">
                            <span>Joueurs — une ligne par joueur : <code>Nom, code FIDE</code> (séparateurs , ; ou tabulation ; le code FIDE est facultatif, collez aussi un CSV)</span>
                            <textarea name="players_raw" rows="8" placeholder="Doe, John, 1234567&#10;Martin, Jane"></textarea>
                        </label>
                        <label class="clubs-local-check">
                            <input type="checkbox" name="clubs_skip_header" value="1">
                            Ignorer la première ligne (en-tête CSV)
                        </label>
                        <div class="clubs-local-radios">
                            <label><input type="radio" name="clubs_mode" value="merge" checked> Fusionner (les lignes collées écrasent les joueurs de même code FIDE, les autres sont conservés)</label>
                            <label><input type="radio" name="clubs_mode" value="replace"> Remplacer toute la liste du club</label>
                        </div>
                        <button type="submit" class="profile-search-btn">Enregistrer les joueurs</button>
                        <p class="clubs-local-note">Écrit <code>php/config/clubs.json</code> (fichier versionné, non uploadé). La fiche de chaque joueur apparaît ensuite sur la page Profil, mode Club.</p>
                    </form>

                    <form class="clubs-local-card" method="post" action="profile.php">
                        <input type="hidden" name="action" value="clubs_ffe_import">
                        <h3>Import FFE — page tournoi</h3>
                        <label class="clubs-local-field">
                            <span>URL de la liste des participants sur echecs.asso.fr</span>
                            <input type="url" name="ffe_url" required
                                   placeholder="https://www.echecs.asso.fr/Resultats.aspx?URL=Tournois/Id/74370/74370&Action=Ls">
                        </label>
                        <button type="submit" class="profile-search-btn">Analyser la page</button>
                        <p class="clubs-local-note">Récupère les joueurs de chaque club présent dans le tableau, pour les ajouter ensuite (en dur) dans <code>clubs.json</code>.</p>
                    </form>

                    <?php if (is_array($ffeGroups) && $ffeGroups !== []): ?>
                    <form class="clubs-local-card clubs-local-card--wide" method="post" action="profile.php">
                        <input type="hidden" name="action" value="clubs_ffe_save">
                        <input type="hidden" name="ffe_payload" value="<?php echo htmlspecialchars(json_encode($ffeGroups, JSON_UNESCAPED_UNICODE), ENT_QUOTES); ?>">
                        <h3>Clubs trouvés — cocher ceux à importer</h3>
                        <div class="clubs-local-groups">
                            <?php foreach ($ffeGroups as $gName => $gPlayers): ?>
                                <label class="clubs-local-group">
                                    <input type="checkbox" name="ffe_clubs[]" value="<?php echo htmlspecialchars((string)$gName, ENT_QUOTES); ?>" checked>
                                    <strong><?php echo htmlspecialchars((string)$gName); ?></strong>
                                    <span><?php echo count($gPlayers); ?> joueur(s)</span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <label class="clubs-local-field clubs-local-field--narrow">
                            <span>Pays des nouveaux clubs</span>
                            <select name="ffe_country">
                                <option value="FRA" selected>France</option>
                                <option value="ENG">England</option>
                                <option value="ESP">España</option>
                                <option value="GER">Deutschland</option>
                            </select>
                        </label>
                        <button type="submit" class="profile-search-btn">Ajouter les clubs cochés</button>
                        <p class="clubs-local-note">Les joueurs existants (même nom) sont conservés avec leur code FIDE. Les joueurs importés n’ont pas de code FIDE : complétez-les ensuite via l’éditeur si besoin.</p>
                    </form>
                    <?php endif; ?>

                    <form class="clubs-local-card" method="post" action="profile.php">
                        <input type="hidden" name="action" value="clubs_ffe_club_search">
                        <h3>Import FFE — effectif d’un club</h3>
                        <label class="clubs-local-field">
                            <span>Nom du club (recherche fédérale, ex. : La Dame de Bellefontaine)</span>
                            <input type="text" name="ffe_club_name" required minlength="3"
                                   placeholder="Bellefontaine">
                        </label>
                        <button type="submit" class="profile-search-btn">Rechercher le club</button>
                        <p class="clubs-local-note">Recherche par nom sur echecs.asso.fr, puis import de tous les licenciés du club (nom + n° de licence FFE) dans <code>clubs.json</code>.</p>
                    </form>

                    <?php if (is_array($ffeClubList) && $ffeClubList !== []): ?>
                    <form class="clubs-local-card clubs-local-card--wide" method="post" action="profile.php">
                        <input type="hidden" name="action" value="clubs_ffe_club_save">
                        <h3>Clubs trouvés — importer l’effectif</h3>
                        <div class="clubs-local-groups">
                            <?php foreach ($ffeClubList as $club): ?>
                                <label class="clubs-local-group">
                                    <input type="radio" name="ffe_club_ref"
                                           value="<?php echo (int)$club['ref']; ?>" required>
                                    <strong><?php echo htmlspecialchars((string)$club['name']); ?></strong>
                                    <span><?php echo htmlspecialchars(trim(($club['dep'] ?? '') . ' — ' . ($club['commune'] ?? ''), ' —')); ?></span>
                                    <input type="hidden" name="ffe_club_names[<?php echo (int)$club['ref']; ?>]"
                                           value="<?php echo htmlspecialchars((string)$club['name'], ENT_QUOTES); ?>">
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <button type="submit" class="profile-search-btn">Importer l’effectif du club sélectionné</button>
                        <p class="clubs-local-note">Les joueurs existants (même nom) sont conservés. Le n° de licence FFE est enregistré ; le code FIDE reste à compléter via l’éditeur si besoin.</p>
                    </form>
                    <?php endif; ?>
                </div>
            </section>
            <?php endif; ?>

            <div class="profile-levels" aria-labelledby="profile-levels-title">
                <div class="profile-levels-head">
                    <h2 id="profile-levels-title">
                        <?php echo htmlspecialchars($translations['profile_levels_title'] ?? 'Levels obtenus'); ?>
                    </h2>
                    <span class="profile-levels-count" id="profileLevelsCount">0 / 0</span>
                </div>

                <ul class="profile-levels-list" id="profileLevelsList" role="list"></ul>

                <p class="profile-levels-empty" id="profileLevelsEmpty" hidden>
                    <i class="bi bi-emoji-neutral" aria-hidden="true"></i>
                    <?php echo htmlspecialchars($translations['profile_levels_empty'] ?? 'Aucun level complété pour le moment.'); ?>
                </p>
            </div>

            <div class="profile-app" id="profileApp" aria-labelledby="profile-app-title">
                <div class="profile-levels-head">
                    <h2 id="profile-app-title">
                        <i class="bi bi-phone" aria-hidden="true"></i>
                        <?php echo htmlspecialchars($translations['pf_app_title'] ?? "Installer l'application"); ?>
                    </h2>
                </div>
                <div class="profile-app-grid">
                    <div class="profile-app-card" data-os="android">
                        <h3><i class="bi bi-android2" aria-hidden="true"></i> Android</h3>
                        <?php if ($apkVersion !== ''): ?>
                        <span class="profile-app-version">
                            <?php echo htmlspecialchars(str_replace('{version}', $apkVersion, $translations['pf_app_version'] ?? 'Version disponible : {version}')); ?>
                        </span>
                        <?php endif; ?>
                        <a class="profile-search-btn profile-app-btn" href="<?php echo htmlspecialchars($apkPath); ?>" download="<?php echo htmlspecialchars($apkName); ?>">
                            <i class="bi bi-download" aria-hidden="true"></i>
                            <span><?php echo htmlspecialchars($translations['pf_app_android_btn'] ?? "Télécharger l'APK"); ?></span>
                        </a>
                        <div class="profile-app-qr">
                            <div id="profileApkQr" role="img" aria-label="<?php echo htmlspecialchars($translations['pf_app_qr'] ?? "Scannez ce QR code pour partager l'application"); ?>"></div>
                            <span class="profile-app-qr-label"><?php echo htmlspecialchars($translations['pf_app_qr'] ?? "Scannez ce QR code pour partager l'application"); ?></span>
                        </div>
                        <p><?php echo htmlspecialchars($translations['pf_app_android_note'] ?? "Ouvrez le fichier téléchargé, puis autorisez l'installation depuis cette source."); ?></p>
                    </div>
                    <div class="profile-app-card" data-os="ios">
                        <h3><i class="bi bi-apple" aria-hidden="true"></i> iPhone / iPad</h3>
                        <button type="button" class="profile-search-btn profile-app-btn" id="profileIosBtn" aria-expanded="false" aria-controls="profileIosSteps">
                            <i class="bi bi-box-arrow-down" aria-hidden="true"></i>
                            <span><?php echo htmlspecialchars($translations['pf_app_ios_btn'] ?? 'Installer sur iPhone'); ?></span>
                        </button>
                        <div class="profile-app-qr">
                            <div id="profileIosQr" role="img" aria-label="<?php echo htmlspecialchars($translations['pf_app_qr'] ?? "Scannez ce QR code pour partager l'application"); ?>"></div>
                            <span class="profile-app-qr-label"><?php echo htmlspecialchars($translations['pf_app_qr'] ?? "Scannez ce QR code pour partager l'application"); ?></span>
                        </div>
                        <div class="profile-app-link">
                            <a href="index.php" id="profileIosLink">index.php</a>
                            <button type="button" class="profile-app-copy" id="profileIosCopy"
                                    data-done="<?php echo htmlspecialchars($translations['pf_app_ios_copied'] ?? 'Lien copié !'); ?>">
                                <i class="bi bi-clipboard" aria-hidden="true"></i>
                                <span><?php echo htmlspecialchars($translations['pf_app_ios_copy'] ?? 'Copier le lien'); ?></span>
                            </button>
                        </div>
                        <ol class="profile-app-steps" id="profileIosSteps" hidden>
                            <li id="profileIosStepOpen"><?php echo htmlspecialchars($translations['pf_app_ios_step1'] ?? 'Ouvrez ce lien dans Safari :'); ?> <strong class="profile-app-steps-url"></strong></li>
                            <li><?php echo htmlspecialchars($translations['pf_app_ios_step2'] ?? 'Touchez le bouton Partager (carré avec une flèche).'); ?></li>
                            <li><?php echo htmlspecialchars($translations['pf_app_ios_step3'] ?? "Choisissez « Sur l'écran d'accueil », puis « Ajouter »."); ?></li>
                        </ol>
                        <p><?php echo htmlspecialchars($translations['pf_app_ios_note'] ?? "Dans Safari : bouton Partager, puis « Sur l'écran d'accueil »."); ?></p>
                        <script>
                            // Bouton « Installer sur iPhone » : affiche les étapes Safari ; lien de l'app (absolu) + copie
                            (function () {
                                var btn = document.getElementById("profileIosBtn");
                                var steps = document.getElementById("profileIosSteps");
                                var link = document.getElementById("profileIosLink");
                                var copy = document.getElementById("profileIosCopy");
                                if (!btn || !steps || !link || !copy) return;
                                var url = new URL("index.php", location.href).href;
                                link.href = url;
                                link.textContent = url;
                                steps.querySelector(".profile-app-steps-url").textContent = url;
                                btn.addEventListener("click", function () {
                                    steps.hidden = !steps.hidden;
                                    btn.setAttribute("aria-expanded", steps.hidden ? "false" : "true");
                                });
                                var label = copy.querySelector("span");
                                var initial = label.textContent;
                                var done = function () {
                                    label.textContent = copy.dataset.done;
                                    setTimeout(function () { label.textContent = initial; }, 2000);
                                };
                                copy.addEventListener("click", function () {
                                    if (navigator.clipboard && navigator.clipboard.writeText) {
                                        navigator.clipboard.writeText(url).then(done, function () { window.prompt("", url); });
                                    } else {
                                        window.prompt("", url);
                                    }
                                });
                            })();
                        </script>
                    </div>
                </div>
                <?php // Chargée ici (et non en bas de page) : le script inline qui suit en a besoin immédiatement ?>
                <script src="js/qrcode.min.js?v=<?php echo htmlspecialchars((string)$assetVersion); ?>"></script>
                <script>
                    // QR codes de partage téléphone → téléphone : lien APK (Android) et lien de l'app (iOS).
                    // URLs absolues construites depuis l'hôte courant : aucun domaine codé en dur.
                    (function () {
                        if (typeof qrcode !== "function") return;
                        var render = function (id, text) {
                            var el = document.getElementById(id);
                            if (!el) return;
                            var qr = qrcode(0, "M");
                            qr.addData(text);
                            qr.make();
                            el.innerHTML = qr.createImgTag(4, 4);
                        };
                        render("profileApkQr", new URL(<?php echo json_encode($apkPath); ?>, location.href).href);
                        render("profileIosQr", new URL("index.php", location.href).href);
                    })();
                </script>
                <script>
                    // OS du visiteur : iPhone/iPad -> pas d’APK (carte Android masquée) ; Android -> carte iPhone masquée ; ordinateur -> les deux.
                    (function () {
                        var ua = navigator.userAgent || "";
                        var ios = /iPhone|iPad|iPod/i.test(ua) || (navigator.platform === "MacIntel" && navigator.maxTouchPoints > 1);
                        var android = !ios && /Android/i.test(ua);
                        var box = document.getElementById("profileApp");
                        if (!box) return;
                        // déjà dans l’app (WebView de l’APK ou icône installée) : rien à installer
                        var inApp = /; wv\)/.test(ua) || navigator.standalone === true
                            || (window.matchMedia && window.matchMedia("(display-mode: standalone)").matches);
                        if (inApp) { box.hidden = true; return; }
                        if (!ios && !android) return;
                        box.dataset.os = ios ? "ios" : "android";
                        box.querySelectorAll(".profile-app-card[data-os]").forEach(function (card) {
                            card.hidden = card.dataset.os !== box.dataset.os;
                        });
                        // iPhone, vrai navigateur (pas la vue intégrée de WhatsApp, Instagram…) : la page est
                        // installable telle quelle, inutile de rouvrir le lien ; étapes affichées d'office.
                        if (ios && /Safari\//.test(ua)) {
                            document.getElementById("profileIosStepOpen").hidden = true;
                            document.getElementById("profileIosSteps").hidden = false;
                            document.getElementById("profileIosBtn").setAttribute("aria-expanded", "true");
                        }
                    })();
                </script>
            </div>

            <div class="profile-actions">
                <button type="button" class="profile-reset-all-btn" id="profileResetAllBtn">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                    <span><?php echo htmlspecialchars($translations['profile_reset_all'] ?? 'Réinitialiser tous les levels'); ?></span>
                </button>
                <!-- Double confirmation dans la page (pas de window.confirm : bloqué en WebView / app iPhone) -->
                <div class="profile-reset-confirm" id="profileResetConfirm" hidden>
                    <p class="profile-reset-confirm-msg" data-step="1">
                        <?php echo htmlspecialchars($translations['profile_reset_confirm1'] ?? 'Réinitialiser TOUS les levels ?'); ?>
                    </p>
                    <p class="profile-reset-confirm-msg" data-step="2" hidden>
                        <?php echo htmlspecialchars($translations['profile_reset_confirm2'] ?? 'Vraiment sûr ? Toute votre progression sera définitivement effacée.'); ?>
                    </p>
                    <div class="profile-reset-confirm-actions">
                        <button type="button" class="profile-reset-cancel" data-reset="cancel">
                            <?php echo htmlspecialchars($translations['cancel'] ?? 'Annuler'); ?>
                        </button>
                        <button type="button" class="profile-reset-yes" data-reset="yes">
                            <span data-step="1"><?php echo htmlspecialchars($translations['profile_reset_yes1'] ?? 'Oui, continuer'); ?></span>
                            <span data-step="2" hidden><?php echo htmlspecialchars($translations['profile_reset_yes2'] ?? 'Oui, tout effacer'); ?></span>
                        </button>
                    </div>
                </div>
                <p class="profile-reset-all-done" id="profileResetDone" role="status" aria-live="polite" hidden>
                    <?php echo htmlspecialchars($translations['profile_reset_done'] ?? 'Progression réinitialisée.'); ?>
                </p>
                <p class="profile-reset-all-note">
                    <?php echo htmlspecialchars($translations['profile_reset_all_note'] ?? 'Cette action efface toute votre progression (levels, victoires, préférences).'); ?>
                </p>
            </div>
        </section>
    </main>
</div>

<script src="js/kchess/ui/bot-training-progress.js?v=<?php echo htmlspecialchars((string)$assetVersion); ?>"></script>
<?php if ($isLocal): ?>
<div class="profile-modal" id="profileAddModal" role="dialog" aria-modal="true" aria-labelledby="profileAddTitle" hidden>
    <form class="profile-modal-card profile-add-card" id="profileAddForm" novalidate>
        <header class="profile-modal-head">
            <h2 class="profile-modal-title" id="profileAddTitle"><?php echo htmlspecialchars($translations['pf_add_game'] ?? 'Ajouter une partie'); ?></h2>
            <button type="button" class="profile-modal-close" data-add="close" aria-label="<?php echo htmlspecialchars($translations['pf_close'] ?? 'Fermer'); ?>">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </header>
        <label class="profile-add-field">
            <span><?php echo htmlspecialchars($translations['pf_add_pgn'] ?? 'Coups (PGN)'); ?></span>
            <textarea name="pgn" rows="6" spellcheck="false" placeholder="1. e4 e5 2. Nf3 Nc6 ..."></textarea>
        </label>
        <label class="profile-add-field">
            <span><?php echo htmlspecialchars($translations['pf_add_name'] ?? 'Nom de la partie'); ?></span>
            <input type="text" name="title" maxlength="80" autocomplete="off">
        </label>
        <label class="profile-add-field">
            <span><?php echo htmlspecialchars($translations['pf_add_players'] ?? 'Joueurs'); ?></span>
            <input type="text" name="players" maxlength="120" placeholder="Blancs – Noirs" autocomplete="off">
        </label>
        <div class="profile-add-row">
            <label class="profile-add-field">
                <span><?php echo htmlspecialchars($translations['pf_add_place'] ?? 'Lieu'); ?></span>
                <input type="text" name="place" maxlength="80" autocomplete="off">
            </label>
            <label class="profile-add-field profile-add-year">
                <span><?php echo htmlspecialchars($translations['pf_add_year'] ?? 'Année'); ?></span>
                <input type="number" name="year" min="1400" max="2100">
            </label>
            <label class="profile-add-field profile-add-result">
                <span><?php echo htmlspecialchars($translations['pf_add_result'] ?? 'Résultat'); ?></span>
                <select name="result">
                    <option value="1-0">1-0</option>
                    <option value="0-1">0-1</option>
                    <option value="1/2-1/2">½-½</option>
                    <option value="*">*</option>
                </select>
            </label>
        </div>
        <p class="profile-add-msg" id="profileAddMsg" role="status" aria-live="polite"></p>
        <p class="profile-add-note"><i class="bi bi-hdd" aria-hidden="true"></i> <?php echo htmlspecialchars($translations['pf_add_local_note'] ?? 'Visible uniquement en localhost. La partie est enregistrée dans config/parties.json.'); ?></p>
        <div class="profile-add-actions">
            <button type="button" class="profile-add-cancel" data-add="close"><?php echo htmlspecialchars($translations['cancel'] ?? 'Annuler'); ?></button>
            <button type="submit" class="profile-search-btn"><?php echo htmlspecialchars($translations['pf_add_save'] ?? 'Enregistrer'); ?></button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="profile-modal" id="profileGameModal" role="dialog" aria-modal="true" aria-labelledby="profileModalTitle" hidden>
    <div class="profile-modal-card">
        <header class="profile-modal-head">
            <div>
                <h2 class="profile-modal-title" id="profileModalTitle"></h2>
                <p class="profile-modal-players"></p>
            </div>
            <button type="button" class="profile-modal-close" data-act="close"
                    aria-label="<?php echo htmlspecialchars($translations['pf_close'] ?? 'Fermer'); ?>"
                    title="<?php echo htmlspecialchars($translations['pf_close'] ?? 'Fermer'); ?>">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </header>
        <div class="profile-board profile-modal-board"></div>
        <p class="profile-modal-move" aria-live="polite">&nbsp;</p>
        <div class="profile-modal-controls">
            <button type="button" data-act="start" title="<?php echo htmlspecialchars($translations['pf_start'] ?? 'Début'); ?>" aria-label="<?php echo htmlspecialchars($translations['pf_start'] ?? 'Début'); ?>"><i class="bi bi-skip-start-fill" aria-hidden="true"></i></button>
            <button type="button" data-act="prev" title="<?php echo htmlspecialchars($translations['pf_prev'] ?? 'Coup précédent'); ?>" aria-label="<?php echo htmlspecialchars($translations['pf_prev'] ?? 'Coup précédent'); ?>"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
            <button type="button" data-act="play" class="is-primary"><i class="bi bi-pause-fill" aria-hidden="true"></i></button>
            <button type="button" data-act="next" title="<?php echo htmlspecialchars($translations['pf_next'] ?? 'Coup suivant'); ?>" aria-label="<?php echo htmlspecialchars($translations['pf_next'] ?? 'Coup suivant'); ?>"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
            <button type="button" data-act="end" title="<?php echo htmlspecialchars($translations['pf_end'] ?? 'Fin'); ?>" aria-label="<?php echo htmlspecialchars($translations['pf_end'] ?? 'Fin'); ?>"><i class="bi bi-skip-end-fill" aria-hidden="true"></i></button>
            <span class="profile-modal-count">0 / 0</span>
        </div>
    </div>
</div>

<?php
// Textes exposés au JavaScript : clés fide_* (sans le préfixe) et pf_* (telles quelles)
$profileI18n = [];
foreach ($translations as $k => $v) {
    if (!is_string($v)) continue;
    if (strpos($k, 'fide_') === 0) $profileI18n[substr($k, 5)] = $v;
    elseif (strpos($k, 'pf_') === 0) $profileI18n[$k] = $v;
}
// Parties affichées à gauche (config/parties.json)
$profileParties = [];
$partiesFile = __DIR__ . '/config/parties.json';
if (is_file($partiesFile)) {
    $decoded = json_decode((string)file_get_contents($partiesFile), true);
    if (isset($decoded['games']) && is_array($decoded['games'])) $profileParties = $decoded['games'];
}
// Clubs et leurs joueurs (config/clubs.json)
$profileClubs = [];
$clubsFile = __DIR__ . '/config/clubs.json';
if (is_file($clubsFile)) {
    $decodedClubs = json_decode((string)file_get_contents($clubsFile), true);
    if (isset($decodedClubs['clubs']) && is_array($decodedClubs['clubs'])) $profileClubs = $decodedClubs['clubs'];
}
$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
?>
<script>
window.PROFILE_I18N = <?php echo json_encode($profileI18n, $jsonFlags); ?>;
window.PROFILE_PARTIES = <?php echo json_encode($profileParties, $jsonFlags); ?>;
window.PROFILE_LANG = <?php echo json_encode($currentLang); ?>;
window.PROFILE_CLUBS = <?php echo json_encode($profileClubs, $jsonFlags); ?>;
window.PROFILE_LOCAL = <?php echo $isLocal ? 'true' : 'false'; ?>;
</script>
<script src="js/kchess/ui/pgn-parser.js?v=<?php echo htmlspecialchars((string)$assetVersion); ?>"></script>
<script src="js/kchess/ui/profile.js?v=<?php echo htmlspecialchars((string)$assetVersion); ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const picker = document.getElementById('homeLangPicker');
    const trigger = document.getElementById('langTrigger');
    const dropdown = document.getElementById('langDropdown');
    if (!picker || !trigger || !dropdown) return;

    const close = () => { dropdown.hidden = true; trigger.setAttribute('aria-expanded', 'false'); };
    const open  = () => { dropdown.hidden = false; trigger.setAttribute('aria-expanded', 'true'); };

    trigger.addEventListener('click', (e) => {
        e.stopPropagation();
        if (dropdown.hidden) open(); else close();
    });
    document.addEventListener('click', (e) => {
        if (!dropdown.hidden && !picker.contains(e.target)) close();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !dropdown.hidden) { close(); trigger.focus(); }
    });
    dropdown.querySelectorAll('.home-navbar-lang-item').forEach(item => {
        item.addEventListener('click', () => close());
    });
});
</script>

<?php if ($profileStandalone): ?>
</body>
</html>
<?php endif; ?>