<?php
// infos.php — page « À propos » : à quoi sert l'appli et comment l'utiliser (fr / en / es / de)
require_once __DIR__ . '/config-loader.php';
if (function_exists('kchess_maintenance_gate')) { kchess_maintenance_gate(); }
$config = loadGameConfig();
$lang = $config['current_lang'] ?? 'fr';
$version = getVersion();

$langFlags = []; $langNames = [];
foreach ($config['lang_meta'] ?? [] as $code => $meta) {
    $langFlags[$code] = $meta['flag'] ?? '';
    $langNames[$code] = $meta['name'] ?? strtoupper($code);
}

// ── Textes (autonomes : pas besoin de toucher aux fichiers lang/*.json) ──
$T = [
'fr' => [
    'title' => 'À propos de CharlyChess',
    'kicker' => 'La Dame de Bellefontaine · App Chess Club training',
    'intro' => 'CharlyChess est une application d’apprentissage et d’entraînement aux échecs, pensée pour les élèves du club : on part de zéro, on joue contre des robots de plus en plus forts et on progresse niveau après niveau.',
    'sections' => [
        ['bi-bullseye', 'À quoi ça sert ?', [
            'S’entraîner seul, quand on veut, sans inscription ni compte.',
            'Apprendre en jouant : chaque niveau est un adversaire un peu plus fort que le précédent.',
            'Suivre sa progression et se fixer un objectif : battre le niveau 16, qui vise un niveau d’environ 1200 Elo minimum.']],
        ['bi-ladder', 'Les 16 niveaux', [
            'Niveaux 1 à 8 : robots simples qui réfléchissent un coup à l’avance (profondeur 1), de ~250 à ~1400 Elo (estimations).',
            'Niveaux supérieurs : robots qui calculent plus loin (profondeur 2 ou plus). Le niveau 16 est le défi final.',
            'Le numéro du niveau est aussi la durée de la partie en minutes (niveau 5 = 5 minutes), avec un incrément par coup : +1 s au niveau 1, +5 s au niveau 5… et +30 s dès le niveau 16.']],
        ['bi-trophy', 'Débloquer le niveau suivant', [
            'Gagnez une fois avec les Blancs, une fois avec les Noirs et une fois en choisissant « Aléatoire » : les trois icônes s’allument et le niveau suivant se débloque.',
            'Votre progression est enregistrée sur votre appareil. Le bouton rouge R remet un niveau à zéro.']],
        ['bi-controller', 'Les modes de jeu', [
            'Contre un robot (niveaux 1 à 16).',
            'Humain contre humain sur le même écran, et Chess960 (position de départ aléatoire).',
            'Jouer en ligne : ouvre Chess.com ou Lichess avec la cadence de votre choix.',
            'Pendule autonome pour vos parties sur un vrai échiquier.']],
        ['bi-tools', 'Pendant la partie', [
            'Les pièces prises sont regroupées par type, avec l’avantage de matériel.',
            'L’historique des coups se copie en PGN ou en FEN pour l’analyser ailleurs.',
            'Vous pouvez tourner l’échiquier, couper le son et rejouer avec la même couleur.']],
        ['bi-person-circle', 'Profil et club', [
            'Cherchez un joueur par nom ou code FIDE, retrouvez les joueurs d’un club et suivez vos niveaux terminés.',
            'Sur l’ordinateur du club, on peut aussi importer ses parties de tournoi (FFE).']],
        ['bi-shield-check', 'Vos données', [
            'Pas de compte : la progression et les préférences restent dans votre navigateur. Vider les données du navigateur les efface.']],
        ['bi-phone', 'Installer l’application', [
            'Sur téléphone ou tablette, utilisez « Ajouter à l’écran d’accueil » (PWA). Une application Android est aussi disponible.',
            'Disponible en français, anglais, espagnol et allemand.']],
    ],
    'home' => 'Retour à l’accueil', 'profile' => 'Mon profil', 'lang' => 'Langue', 'by' => 'Conçu pour les élèves du club La Dame de Bellefontaine (Martinique).',
],
'en' => [
    'title' => 'About CharlyChess',
    'kicker' => 'La Dame de Bellefontaine · App Chess Club training',
    'intro' => 'CharlyChess is a chess learning and training app built for the club’s students: start from scratch, play against stronger and stronger bots, and move up level after level.',
    'sections' => [
        ['bi-bullseye', 'What is it for?', [
            'Practise alone, whenever you like, with no sign-up or account.',
            'Learn by playing: each level is a slightly stronger opponent than the one before.',
            'Track your progress and aim for a goal: beat level 16, which targets a strength of about 1200 Elo or more.']],
        ['bi-ladder', 'The 16 levels', [
            'Levels 1 to 8: simple bots that think one move ahead (depth 1), from ~250 to ~1400 Elo (estimates).',
            'Higher levels: bots that calculate deeper (depth 2 or more). Level 16 is the final challenge.',
            'The level number is also the game length in minutes (level 5 = 5 minutes), with an increment per move: +1 s at level 1, +5 s at level 5… and +30 s from level 16.']],
        ['bi-trophy', 'Unlocking the next level', [
            'Win once as White, once as Black and once with “Random”: the three icons light up and the next level unlocks.',
            'Your progress is saved on your device. The red R button resets a level.']],
        ['bi-controller', 'Game modes', [
            'Against a bot (levels 1 to 16).',
            'Human vs human on the same screen, and Chess960 (random starting position).',
            'Play online: opens Chess.com or Lichess with the time control you choose.',
            'A standalone clock for games on a real board.']],
        ['bi-tools', 'During the game', [
            'Captured pieces are grouped by type, with the material advantage.',
            'Copy the move list as PGN or FEN to analyse it elsewhere.',
            'You can flip the board, mute the sound and replay with the same colour.']],
        ['bi-person-circle', 'Profile and club', [
            'Look up a player by name or FIDE ID, find a club’s players and follow your completed levels.',
            'On the club computer you can also import your tournament games (FFE).']],
        ['bi-shield-check', 'Your data', [
            'No account: progress and preferences stay in your browser. Clearing the browser data erases them.']],
        ['bi-phone', 'Install the app', [
            'On a phone or tablet, use “Add to home screen” (PWA). An Android app is also available.',
            'Available in French, English, Spanish and German.']],
    ],
    'home' => 'Back to home', 'profile' => 'My profile', 'lang' => 'Language', 'by' => 'Made for the students of the club La Dame de Bellefontaine (Martinique).',
],
'es' => [
    'title' => 'Acerca de CharlyChess',
    'kicker' => 'La Dame de Bellefontaine · App Chess Club training',
    'intro' => 'CharlyChess es una aplicación de aprendizaje y entrenamiento de ajedrez pensada para los alumnos del club: se empieza desde cero, se juega contra robots cada vez más fuertes y se avanza nivel a nivel.',
    'sections' => [
        ['bi-bullseye', '¿Para qué sirve?', [
            'Entrenar solo, cuando quieras, sin registro ni cuenta.',
            'Aprender jugando: cada nivel es un rival algo más fuerte que el anterior.',
            'Seguir tu progreso y fijarte una meta: vencer el nivel 16, que apunta a una fuerza de unos 1200 Elo como mínimo.']],
        ['bi-ladder', 'Los 16 niveles', [
            'Niveles 1 a 8: robots sencillos que piensan una jugada por delante (profundidad 1), de ~250 a ~1400 Elo (estimaciones).',
            'Niveles superiores: robots que calculan más lejos (profundidad 2 o más). El nivel 16 es el reto final.',
            'El número del nivel es también la duración de la partida en minutos (nivel 5 = 5 minutos), con incremento por jugada: +1 s en el nivel 1, +5 s en el nivel 5… y +30 s desde el nivel 16.']],
        ['bi-trophy', 'Desbloquear el siguiente nivel', [
            'Gana una vez con blancas, una con negras y una eligiendo «Aleatorio»: los tres iconos se iluminan y se desbloquea el siguiente nivel.',
            'Tu progreso se guarda en tu dispositivo. El botón rojo R reinicia un nivel.']],
        ['bi-controller', 'Modos de juego', [
            'Contra un robot (niveles 1 a 16).',
            'Humano contra humano en la misma pantalla, y Chess960 (posición inicial aleatoria).',
            'Jugar en línea: abre Chess.com o Lichess con el ritmo que elijas.',
            'Un reloj independiente para tus partidas en un tablero real.']],
        ['bi-tools', 'Durante la partida', [
            'Las piezas capturadas se agrupan por tipo, con la ventaja de material.',
            'Copia las jugadas en PGN o FEN para analizarlas en otro sitio.',
            'Puedes girar el tablero, silenciar el sonido y volver a jugar con el mismo color.']],
        ['bi-person-circle', 'Perfil y club', [
            'Busca a un jugador por nombre o código FIDE, encuentra a los jugadores de un club y sigue tus niveles completados.',
            'En el ordenador del club también se pueden importar tus partidas de torneo (FFE).']],
        ['bi-shield-check', 'Tus datos', [
            'Sin cuenta: el progreso y las preferencias se quedan en tu navegador. Borrar los datos del navegador los elimina.']],
        ['bi-phone', 'Instalar la aplicación', [
            'En móvil o tableta, usa «Añadir a la pantalla de inicio» (PWA). También hay una aplicación Android.',
            'Disponible en francés, inglés, español y alemán.']],
    ],
    'home' => 'Volver al inicio', 'profile' => 'Mi perfil', 'lang' => 'Idioma', 'by' => 'Creada para los alumnos del club La Dame de Bellefontaine (Martinica).',
],
'de' => [
    'title' => 'Über CharlyChess',
    'kicker' => 'La Dame de Bellefontaine · App Chess Club training',
    'intro' => 'CharlyChess ist eine Lern- und Trainings-App für Schach, entwickelt für die Schülerinnen und Schüler des Clubs: Man beginnt bei null, spielt gegen immer stärkere Roboter und steigt Stufe für Stufe auf.',
    'sections' => [
        ['bi-bullseye', 'Wozu dient sie?', [
            'Allein trainieren, wann man möchte, ohne Anmeldung und ohne Konto.',
            'Spielend lernen: Jede Stufe ist ein etwas stärkerer Gegner als die vorherige.',
            'Den Fortschritt verfolgen und ein Ziel setzen: Stufe 16 besiegen, die mindestens etwa 1200 Elo anstrebt.']],
        ['bi-ladder', 'Die 16 Stufen', [
            'Stufen 1 bis 8: einfache Roboter, die einen Zug vorausdenken (Tiefe 1), von ~250 bis ~1400 Elo (Schätzwerte).',
            'Höhere Stufen: Roboter, die weiter rechnen (Tiefe 2 oder mehr). Stufe 16 ist die letzte Herausforderung.',
            'Die Stufennummer ist zugleich die Partiedauer in Minuten (Stufe 5 = 5 Minuten), mit Inkrement pro Zug: +1 s bei Stufe 1, +5 s bei Stufe 5 … und +30 s ab Stufe 16.']],
        ['bi-trophy', 'Die nächste Stufe freischalten', [
            'Gewinne einmal mit Weiß, einmal mit Schwarz und einmal mit „Zufall“: Die drei Symbole leuchten auf und die nächste Stufe wird freigeschaltet.',
            'Dein Fortschritt wird auf deinem Gerät gespeichert. Die rote Taste R setzt eine Stufe zurück.']],
        ['bi-controller', 'Spielmodi', [
            'Gegen einen Roboter (Stufen 1 bis 16).',
            'Mensch gegen Mensch auf demselben Bildschirm und Chess960 (zufällige Grundstellung).',
            'Online spielen: öffnet Chess.com oder Lichess mit der gewählten Bedenkzeit.',
            'Eine eigenständige Schachuhr für Partien am echten Brett.']],
        ['bi-tools', 'Während der Partie', [
            'Geschlagene Figuren werden nach Art gruppiert, mit dem Materialvorteil.',
            'Die Züge lassen sich als PGN oder FEN kopieren, um sie anderswo zu analysieren.',
            'Du kannst das Brett drehen, den Ton ausschalten und mit derselben Farbe neu spielen.']],
        ['bi-person-circle', 'Profil und Verein', [
            'Spieler nach Name oder FIDE-ID suchen, die Spieler eines Vereins finden und die abgeschlossenen Stufen verfolgen.',
            'Auf dem Vereinsrechner lassen sich auch die eigenen Turnierpartien importieren (FFE).']],
        ['bi-shield-check', 'Deine Daten', [
            'Kein Konto: Fortschritt und Einstellungen bleiben in deinem Browser. Das Löschen der Browserdaten entfernt sie.']],
        ['bi-phone', 'App installieren', [
            'Auf Smartphone oder Tablet „Zum Startbildschirm hinzufügen“ (PWA) nutzen. Es gibt auch eine Android-App.',
            'Verfügbar auf Französisch, Englisch, Spanisch und Deutsch.']],
    ],
    'home' => 'Zurück zur Startseite', 'profile' => 'Mein Profil', 'lang' => 'Sprache', 'by' => 'Entwickelt für die Schülerinnen und Schüler des Clubs La Dame de Bellefontaine (Martinique).',
],
];
$t = $T[$lang] ?? $T['fr'];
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
        .info-langs a { text-decoration: none; font-size: 1.3rem; padding: 2px 6px; border-radius: 8px; border: 1px solid transparent; }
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
                   title="<?php echo $h($langNames[$code] ?? strtoupper($code)); ?>"><?php echo $langFlags[$code] ?? $h(strtoupper($code)); ?></a>
            <?php endforeach; ?>
        </nav>
    </div>

    <p class="kicker"><?php echo $h($t['kicker']); ?></p>
    <h1><?php echo $h($t['title']); ?></h1>
    <p class="intro"><?php echo $h($t['intro']); ?></p>

    <div class="grid">
        <?php foreach ($t['sections'] as [$icon, $title, $items]): ?>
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
