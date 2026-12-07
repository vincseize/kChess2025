<?php
// infos.php — page « À propos » : à quoi sert l'appli et comment l'utiliser (textes dans lang/*.json, clé infos_page)
require_once __DIR__ . '/config-loader.php';
require_once __DIR__ . '/lang-flags.php';
if (function_exists('kchess_maintenance_gate')) { kchess_maintenance_gate(); }
$config = loadGameConfig();
$lang = $config['current_lang'] ?? 'fr';
$version = getVersion();

$langFlags = []; $langNames = [];
foreach ($config['lang_meta'] ?? [] as $code => $meta) {
    $langFlags[$code] = $meta['flag'] ?? '';
    $langNames[$code] = $meta['name'] ?? strtoupper($code);
}

// ── Textes : lang/xx.json -> clé « infos_page » (repli : français) ──
$t = $config['lang'][$lang]['infos_page'] ?? ($config['lang']['fr']['infos_page'] ?? null);
if (!is_array($t)) { $t = ['title'=>'CharlyChess','kicker'=>'','intro'=>'','home'=>'Accueil','profile'=>'Profil','lang'=>'Langue','by'=>'','sections'=>[]]; }
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="<?php echo $h($lang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,follow">
    <title><?php echo $h($t['title']); ?> — CharlyChess</title>
    <link rel="icon" type="image/png" href="img/favicon.png">
    <link rel="manifest" href="manifest.json">
    <link rel="stylesheet" href="css/bootstrap-icons.css?v=<?php echo $h($version); ?>">
    <link rel="stylesheet" href="css/kchess/variables.css?v=<?php echo $h($version); ?>">
    <style>
        <?php echo kchess_flag_css(); ?>
        :root { <?php echo getThemeCssVariables($config); ?> }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--site-background, #0B2024); color: var(--site-text, #E6FFFA);
               font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; line-height: 1.55; }
        .info-wrap { max-width: 860px; margin: 0 auto; padding: 16px 16px 40px; }
        .info-top { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 18px; flex-wrap: wrap; }
        .info-link { color: var(--site-text, #E6FFFA); text-decoration: none; border: 1px solid var(--site-border, #28656A);
                     border-radius: 10px; padding: 7px 14px; font-size: .9rem; display: inline-flex; align-items: center; gap: 8px; }
        .info-link:hover { border-color: var(--site-primary, #0891B2); color: #fff; }
        .info-langs { display: flex; gap: 6px; }
        .info-langs a { text-decoration: none; font-size: 1.3rem; padding: 4px 6px; display: inline-flex; border-radius: 8px; border: 1px solid transparent; }
        .info-langs a.is-active { border-color: var(--site-primary, #0891B2); }
        .kicker { color: var(--site-text-muted, #9BC6C1); font-size: .8rem; letter-spacing: .06em; text-transform: uppercase; margin: 8px 0 4px; }
        h1 { font-size: clamp(1.7rem, 4vw, 2.4rem); margin: 0 0 12px; }
        .intro { font-size: 1.05rem; color: var(--site-text-muted, #9BC6C1); margin-bottom: 26px; max-width: 70ch; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 14px; }
        .card { background: var(--site-surface, #12383C); border: 1px solid var(--site-border, #28656A); border-radius: 14px; padding: 16px 18px; }
        .card h2 { font-size: 1.05rem; margin: 0 0 10px; display: flex; align-items: center; gap: 10px; }
        .card h2 i { color: var(--site-primary, #0891B2); font-size: 1.25rem; }
        .card ul { margin: 0; padding-left: 1.1rem; }
        .card li { margin-bottom: 6px; }
        .card li:last-child { margin-bottom: 0; }
        .foot { margin-top: 26px; text-align: center; color: var(--site-text-muted, #9BC6C1); font-size: .85rem; }
    </style>
</head>
<body>
<div class="info-wrap">
    <div class="info-top">
        <a class="info-link" href="index.php"><i class="bi bi-house-door" aria-hidden="true"></i> <?php echo $h($t['home']); ?></a>
        <nav class="info-langs" aria-label="<?php echo $h($t['lang']); ?>">
            <?php foreach (($config['lang'] ?? []) as $code => $_): ?>
                <a href="?lang=<?php echo $h($code); ?>" class="<?php echo $code === $lang ? 'is-active' : ''; ?>"
                   title="<?php echo $h($langNames[$code] ?? strtoupper($code)); ?>"><?php echo kchess_flag_html((string)$code, $config['lang_meta'][$code] ?? []); ?></a>
            <?php endforeach; ?>
        </nav>
    </div>

    <p class="kicker"><?php echo $h($t['kicker']); ?></p>
    <h1><?php echo $h($t['title']); ?></h1>
    <p class="intro"><?php echo $h($t['intro']); ?></p>

    <div class="grid">
        <?php foreach ($t['sections'] as $sec): $icon = $sec['icon'] ?? 'bi-info-circle'; $title = $sec['title'] ?? ''; $items = $sec['items'] ?? []; ?>
        <section class="card">
            <h2><i class="bi <?php echo $h($icon); ?>" aria-hidden="true"></i> <?php echo $h($title); ?></h2>
            <ul>
                <?php foreach ($items as $it): ?><li><?php echo $h($it); ?></li><?php endforeach; ?>
            </ul>
        </section>
        <?php endforeach; ?>
    </div>

    <p style="text-align:center;margin-top:22px">
        <a class="info-link" href="profile.php"><i class="bi bi-person-circle" aria-hidden="true"></i> <?php echo $h($t['profile']); ?></a>
    </p>
    <p class="foot"><?php echo $h($t['by']); ?><br>
        <?php echo $h($config['app_name'] ?? 'CharlyChess'); ?> v<?php echo $h($config['version'] ?? ''); ?> | &copy; LRDS - 2025 - <?php echo date('Y'); ?></p>
</div>
</body>
</html>
