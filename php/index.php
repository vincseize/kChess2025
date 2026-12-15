<?php
require_once __DIR__ . '/config-loader.php';
if (function_exists('kchess_maintenance_gate')) { kchess_maintenance_gate(); }
require_once __DIR__ . '/local-only.php';
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']); // ★ V1.8.5 (audit L6)

// Désactiver le cache pour garantir la fraîcheur des données
header("Cache-Control: no-cache, no-store, must-revalidate"); 
header("Pragma: no-cache"); 
header("Expires: 0"); 

require_once __DIR__ . '/config-loader.php';

require_once __DIR__ . '/seo.php';

$config = loadGameConfig();
$version = getVersion();

// --- LOGIQUE D'AFFICHAGE DU SPLASHSCREEN ---
// Le logo ne s'affiche qu'UNE fois par session : pas au retour du profil, d'une partie, etc.
// (il revient quand le navigateur est fermé puis rouvert)
$referer = $_SERVER['HTTP_REFERER'] ?? '';
$isComingFromApp = (strpos($referer, 'app.php') !== false);

$showSplash = empty($_SESSION['splash_seen'])
    && !$isComingFromApp
    && !isset($_GET['lang'])
    && !isset($_GET['new']);
if ($showSplash) {
    $_SESSION['splash_seen'] = true;
}

// Nettoyage du marqueur de session après vérification pour permettre au Splash de revenir au prochain reload complet
if ($isComingFromApp) {
    unset($_SESSION['from_app']);
}

// Gestion langue et reset
if (isset($_GET['lang'])) {
    $_SESSION['lang'] = $_GET['lang'];
}
// V1.9.1 : URL absolue de base pour les meta de partage (OG / Twitter)
$share_scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$share_base = $share_scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'])), '/') . '/';
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($config['current_lang']); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?php echo htmlspecialchars(kchess_seo_title()); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars(kchess_seo_description()); ?>">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?php echo htmlspecialchars($share_base . 'index.php'); ?>">
    
    <link rel="icon" type="image/svg+xml" href="img/icon.svg">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" sizes="180x180" href="img/icon-180x180.png">
    <meta name="apple-mobile-web-app-title" content="<?php echo htmlspecialchars($config['app_name'] ?? 'CharlyChess'); ?>">
    <meta name="theme-color" content="<?php echo htmlspecialchars($config['colors']['background'] ?? '#0B2024'); ?>">

    <!-- V1.9.1 : meta de partage (WhatsApp / réseaux) -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?php echo htmlspecialchars($config['app_name']); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($config['app_name']); ?>">
    <meta property="og:description" content="Les échecs, progressivement. Jouez contre des bots de niveaux croissants, sans inscription.">
    <meta property="og:url" content="<?php echo htmlspecialchars($share_base . 'index.php'); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($share_base . 'img/icon-512x512.png'); ?>">
    <meta property="og:image:width" content="512">
    <meta property="og:image:height" content="512">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($config['app_name']); ?>">
    <meta name="twitter:description" content="Les échecs, progressivement. Jouez contre des bots de niveaux croissants, sans inscription.">
    <meta name="twitter:image" content="<?php echo htmlspecialchars($share_base . 'img/icon-512x512.png'); ?>">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap-icons.css">
    
    <style>
        :root { --padding-card: clamp(10px, 3vh, 25px); <?php echo getThemeCssVariables($config); ?> }
        html, body { min-height: 100%; margin: 0; padding: 0; background: var(--site-background); }
        body { display: flex; flex-direction: column; overflow-y: auto; }
        
        #splash-screen {
            position: fixed; top: 0; left: 0; width: 100vw; height: 100dvh;
            z-index: 1000000; transition: opacity 0.8s ease-out;
        }

        #gameWrapper { flex: 1; display: flex; justify-content: center; align-items: center; width: 100%; padding: 20px 0; }
        .card-main-container { width: 100%; max-width: 1120px; background: transparent; }
        
        /* Tags flottants */
        .stress-test-tag { position: fixed; bottom: 15px; right: 15px; z-index: 99999; }
    </style>
</head>
<body>

<?php 
    if ($showSplash) {
        $v = $config['splashscreen']['version'] ?? 0;
        $splashFile = 'splashscreens/splashscreen' . $v . '.php';
        if (file_exists(__DIR__ . '/' . $splashFile)) {
            require_once $splashFile;
        }
    }
?>

    <div class="stress-test-tag d-none d-md-block">
        <?php if (kchess_is_local()): // ★ outils dev : local + Desktop uniquement (cf. V1.7.6) ?>
        <a href="admin.php"
           target="_blank"
           rel="noopener noreferrer"
           class="btn btn-outline-secondary btn-sm shadow-sm me-2"
           style="background: var(--site-surface); color: var(--site-text-muted); border-color: var(--site-border); backdrop-filter: blur(4px); border-radius: 10px; font-weight: 600;">
            <i class="bi bi-cloud-arrow-up me-1"></i> Déploiement FTP
        </a>
        <a href="js/kchess/bots/unitTests/Bot_vs_Bot.php"
           target="_blank"
           rel="noopener noreferrer"
           class="btn btn-outline-secondary btn-sm shadow-sm"
           style="background: var(--site-surface); color: var(--site-text-muted); border-color: var(--site-border); backdrop-filter: blur(4px); border-radius: 10px; font-weight: 600;">
            <i class="bi bi-speedometer2 me-1"></i> Stress Test
        </a>
        <?php endif; ?>
    </div>

    <div id="gameWrapper">
        <div class="card-main-container">
            <div class="card-body-scroll" style="padding: var(--padding-card);">
                <?php require_once 'newGame.php'; ?>
            </div>
        </div>
    </div>

    <script src="js/kchess/core/bot-manager.js?v=<?php echo $version; ?>"></script>
    <script>
        window.appConfig = <?php echo getAppConfigJson($config); ?>;
        
        if ('serviceWorker' in navigator) { 
            navigator.serviceWorker.register('sw.js').catch(err => console.log('SW error:', err)); 
        }

        window.addEventListener('load', function() {
            const splash = document.getElementById('splash-screen');
            if (splash) {
                const displayTime = <?php echo $config['splashscreen']['display_time'] ?? 1500; ?>;
                setTimeout(() => {
                    splash.style.opacity = '0';
                    setTimeout(() => splash.remove(), 800);
                }, displayTime);
            }
        });
    </script>
</body>
</html>