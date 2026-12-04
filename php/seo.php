<?php
// seo.php - helpers SEO partages (V2.0 prep : metas pour recherche Google)
// Inclus par index.php et header.php. Canonical construit depuis l'hote courant,
// comme les meta OG de V1.9.1 : aucune URL en dur, migration de domaine sans edition.

function kchess_seo_canonical(): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $path = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    return $scheme . '://' . $host . $path;
}

function kchess_seo_title(): string {
    return 'CharlyChess — Les échecs, progressivement';
}

function kchess_seo_description(): string {
    return 'Jouez aux échecs contre des bots de niveaux progressifs, du débutant à 1600 Elo, ' .
        'sur échiquier interactif. Gratuit, sans inscription.';
}
