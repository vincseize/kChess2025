<?php
// header.php - fragment <head> uniquement, inclus par app.php
require_once __DIR__ . '/config-loader.php';
require_once __DIR__ . '/seo.php';

$config = loadGameConfig();
$version = getVersion();
logConfigInfo($config);
?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?php echo htmlspecialchars(kchess_seo_title()); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars(kchess_seo_description()); ?>">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?php echo htmlspecialchars(kchess_seo_canonical()); ?>">
    
    <link rel="icon" href="img/favicon.png">

    <!-- PWA Meta Tags Essentiels -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="<?php echo htmlspecialchars($config['app_name']); ?>">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="theme-color" content="<?php echo htmlspecialchars($config['colors']['background'] ?? '#0B2024'); ?>">

    <!-- Apple Touch Icons -->
    <link rel="apple-touch-icon" href="img/icon-180x180.png">
    <link rel="apple-touch-icon" sizes="152x152" href="img/icon-152x152.png">
    <link rel="apple-touch-icon" sizes="180x180" href="img/icon-180x180.png">

    <!-- Manifest -->
    <link rel="manifest" href="manifest.json">

    <!-- Bootstrap 5 -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/bootstrap-icons.css">

    <!-- Configuration JavaScript - NORMALISÉE -->
    <script>
        window.appConfig = <?php echo getAppConfigJson($config); ?>;
        console.log('⚙️ Configuration header.php chargée:', {
            app: window.appConfig.app_name,
            version: window.appConfig.version,
            debug_console_log: window.appConfig.debug.console_log,
            chess_engine_console_log: window.appConfig.chess_engine.console_log,
            source: 'header.php'
        });
    </script>

    <!-- CSS Chess réorganisé - AVEC VERSION POUR CACHE -->
    <link href="css/kchess/variables.css?version=<?php echo $version; ?>" rel="stylesheet">
    <link href="css/kchess/layout.css?version=<?php echo $version; ?>" rel="stylesheet">
    <link href="css/kchess/components.css?version=<?php echo $version; ?>" rel="stylesheet">
    <link href="css/kchess/utilities.css?version=<?php echo $version; ?>" rel="stylesheet">
    <link href="css/kchess/chess-board-base.css?version=<?php echo $version; ?>" rel="stylesheet">
    <link href="css/kchess/chess-board-coordinates.css?version=<?php echo $version; ?>" rel="stylesheet">
    <link href="css/kchess/chess-board-states.css?version=<?php echo $version; ?>" rel="stylesheet">
    <link href="css/kchess/chess-board-pieces.css?version=<?php echo $version; ?>" rel="stylesheet">
    <link href="css/kchess/chess-board-animations.css?version=<?php echo $version; ?>" rel="stylesheet">
    <link href="css/kchess/chess-board-special.css?version=<?php echo $version; ?>" rel="stylesheet">
    <link href="css/kchess/chess-pieces.css?version=<?php echo $version; ?>" rel="stylesheet">
    <link href="css/kchess/captured-pieces.css?version=<?php echo $version; ?>" rel="stylesheet">
    <link href="css/kchess/responsive.css?version=<?php echo $version; ?>" rel="stylesheet">
    <link href="css/kchess/promotion-modal.css?version=<?php echo $version; ?>" rel="stylesheet">

    <style>
        :root { <?php echo getThemeCssVariables($config); ?> }
    </style>