<?php
// infos.php — V1.9 : page « Informations » (contenu à venir)
require_once __DIR__ . '/config-loader.php';
if (function_exists('kchess_maintenance_gate')) { kchess_maintenance_gate(); }
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

$config = loadGameConfig();
$assetVersion = htmlspecialchars((string) getVersion(), ENT_QUOTES, 'UTF-8');
$currentLang = $config['current_lang'] ?? 'fr';
$translations = $config['lang'][$currentLang] ?? [];

// ★ V1.8.1 : flags + noms depuis lang_meta (centralisé dans game-config.json)
$langFlags = [];
$langNames = [];
foreach ($config['lang_meta'] ?? [] as $code => $meta) {
    $langFlags[$code] = $meta['flag'] ?? '';
    $langNames[$code] = $meta['name'] ?? strtoupper($code);
}

$infosTitle = $translations['infos_title'] ?? 'Infos';
$infosComing = $translations['infos_coming_soon'] ?? 'Cette page arrive bientôt.';
$infosBack = $translations['infos_back_home'] ?? "Retour à l'accueil";
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($currentLang, ENT_QUOTES, 'UTF-8'); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo htmlspecialchars($infosTitle, ENT_QUOTES, 'UTF-8'); ?> — <?php echo htmlspecialchars($config['app_name'] ?? 'CharlyChess'); ?></title>
    <link rel="icon" type="image/svg+xml" href="img/icon.svg">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap-icons.css">
    <link rel="stylesheet" href="css/kchess/newGame.css?v=<?php echo $assetVersion; ?>">
    <link rel="stylesheet" href="css/kchess/variables.css?v=<?php echo $assetVersion; ?>">
    <style>
        :root { <?php echo getThemeCssVariables($config); ?> }
        html, body { min-height: 100%; margin: 0; padding: 0; background: var(--site-background); color: var(--site-text); }
        body { display: flex; flex-direction: column; min-height: 100dvh; }
        .infos-main {
            flex: 1 0 auto;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: clamp(24px, 5vh, 64px) 16px;
        }
        .infos-card {
            width: 100%;
            max-width: 640px;
            background: var(--site-surface, #fff);
            border: 1px solid var(--site-border, #e2e4e9);
            border-radius: 16px;
            padding: clamp(22px, 3vw, 34px);
        }
        .infos-card h1 {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.35rem;
            margin: 0 0 12px;
        }
        .infos-card h1 i { color: var(--success-color); }
        .infos-card p { color: var(--site-text-muted); margin: 0 0 18px; }
        .infos-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--site-text);
            text-decoration: none;
            font-weight: 600;
        }
        .infos-back:hover, .infos-back:focus-visible { color: var(--success-color); outline: none; }
    </style>
</head>
<body>

<nav class="home-navbar" aria-label="Navigation principale">
    <a href="index.php" class="home-navbar-brand">
        <i class="bi bi-chess-queen" aria-hidden="true"></i>
        <span><?php echo htmlspecialchars($config['app_name'] ?? 'CharlyChess'); ?></span>
        <small class="home-navbar-version" title="Version"><?php echo htmlspecialchars('v' . ($config['version'] ?? '')); ?></small>
    </a>

    <div class="home-navbar-right">
        <a href="infos.php"
           class="home-navbar-info is-active"
           aria-label="<?php echo htmlspecialchars($translations['infos_link_aria'] ?? 'Informations'); ?>"
           title="<?php echo htmlspecialchars($translations['infos_link_aria'] ?? 'Informations'); ?>">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
        </a>

        <a href="profile.php"
           class="home-navbar-profile"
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
                <span class="lang-flag"><?php echo $langFlags[$currentLang] ?? ''; ?></span>
                <i class="bi bi-chevron-down" aria-hidden="true"></i>
            </button>

            <ul class="home-navbar-lang-dropdown"
                id="langDropdown"
                role="listbox"
                aria-label="<?php echo htmlspecialchars($translations['language'] ?? 'Langue'); ?>"
                hidden>
                <?php foreach ($config['lang'] as $langCode => $langData): ?>
                    <li role="option" aria-selected="<?php echo $currentLang === $langCode ? 'true' : 'false'; ?>">
                        <a href="?lang=<?php echo htmlspecialchars($langCode); ?>"
                           class="home-navbar-lang-item <?php echo $currentLang === $langCode ? 'is-active' : ''; ?>"
                           data-lang="<?php echo htmlspecialchars($langCode); ?>"
                           title="<?php echo htmlspecialchars($langNames[$langCode] ?? strtoupper($langCode)); ?>"
                           aria-label="<?php echo htmlspecialchars($langNames[$langCode] ?? strtoupper($langCode)); ?>">
                            <span class="lang-flag"><?php echo $langFlags[$langCode] ?? ''; ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</nav>

<main class="infos-main">
    <section class="infos-card" aria-labelledby="infos-title">
        <h1 id="infos-title">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            <?php echo htmlspecialchars($infosTitle, ENT_QUOTES, 'UTF-8'); ?>
        </h1>
        <p><?php echo htmlspecialchars($infosComing, ENT_QUOTES, 'UTF-8'); ?></p>
        <a class="infos-back" href="index.php">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <?php echo htmlspecialchars($infosBack, ENT_QUOTES, 'UTF-8'); ?>
        </a>
    </section>
</main>

<script>
(function () {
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
})();
</script>
</body>
</html>
