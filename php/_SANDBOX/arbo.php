<?php
// arbo.php - Génère arbo.txt : arborescence + date de modification + tailles (Ko) du projet.
// En-tête : date de génération | version (game-config.json) | copyright.

$exclude = ['node_modules', '.git', 'vendor', 'logs', 'tmp', 'arbo.txt', 'arbo.php', 'bootstrap', 'TEMPLATE_LAYOUT','templateOLD','fonts','tests','webfonts'];
$output = __DIR__ . '/arbo.txt';
$root = dirname(__DIR__, 2);

// Version depuis php/config/game-config.json
$version = '?';
$cfgFile = dirname(__DIR__) . '/config/game-config.json';
if (is_readable($cfgFile)) {
    $cfg = json_decode((string) file_get_contents($cfgFile), true);
    if (is_array($cfg) && !empty($cfg['version'])) $version = (string) $cfg['version'];
}

$h = fopen($output, 'w');

// Ligne alignée : nom | date de modification (colonne fixe) | taille en Ko (alignée à droite)
const ARBO_DATE_COL = 64;
function arbo_line(string $left, string $path, string $size): string {
    $pad = max(2, ARBO_DATE_COL - mb_strlen($left, 'UTF-8'));
    return $left . str_repeat(' ', $pad) . date('Y-m-d H:i', (int) filemtime($path))
        . '  ' . str_pad($size, 12, ' ', STR_PAD_LEFT) . "\n";
}

function scan($dir, $exclude, $depth = 0, $h) {
    $items = array_diff(scandir($dir), ['.', '..']);
    foreach ($items as $item) {
        $path = $dir . '/' . $item;
        if (is_dir($path) && !in_array($item, $exclude)) {
            fwrite($h, arbo_line(str_repeat('  ', $depth) . '📁 ' . $item, $path, ''));
            scan($path, $exclude, $depth + 1, $h);
        } elseif (!is_dir($path)) {
            $sizeKo = number_format(filesize($path) / 1024, 1) . ' Ko';
            fwrite($h, arbo_line(str_repeat('  ', $depth) . '📄 ' . $item, $path, $sizeKo));
        }
    }
}

fwrite($h, "Arborescence du dossier : " . $root . "\n");
fwrite($h, "Généré le : " . date('d/m/Y H:i') . "\n");
fwrite($h, "Version : " . $version . " | Copy; LRDS 2025-" . date('Y') . "\n\n");
scan($root, $exclude, 0, $h);
fclose($h);

echo "Fichier '$output' créé !\n";
?>
