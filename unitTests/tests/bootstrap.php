<?php // /unitTests/tests/bootstrap.php
// Bootstrap PHPUnit CharlyChess : charge les helpers PHP de l'app (config-loader, local-only).
// Aucune base de données, aucun accès réseau, aucun fichier du projet n'est modifié.

$ROOT = dirname(__DIR__, 2);

if (!defined('KCHESS_ROOT')) {
    define('KCHESS_ROOT', str_replace('\\', '/', $ROOT));
}
if (!defined('KCHESS_TESTS')) {
    define('KCHESS_TESTS', true);
}

// logDebug() écrit via error_log : on évite de polluer la sortie des tests.
ini_set('error_log', sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'kchess-tests.log');

require_once KCHESS_ROOT . '/php/config-loader.php';
require_once KCHESS_ROOT . '/php/local-only.php';

/** Lit et décode un JSON du projet (chemin relatif à la racine). */
function kchess_test_json(string $rel): array
{
    $raw = file_get_contents(KCHESS_ROOT . '/' . $rel);
    $data = json_decode((string) $raw, true, 512, JSON_THROW_ON_ERROR);
    return is_array($data) ? $data : [];
}
