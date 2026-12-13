# AGENTS.md — CharlyChess (kChess2025)

## Checklist « mode dev app » — toujours vérifier

Au début de chaque session (et avant chaque release), vérifier que ces éléments existent et sont à jour :

1. **Version** — source unique : `version` dans `php/config/game-config.json` (actuellement `1.9.7`),
   alignée sur la branche/nom de release Git. Aucune autre clé de version ne doit piloter l'app
   (`php/manifest.json` embarque sa propre version PWA `1.9`, volontairement distincte).
2. **README.md** — à la racine, à jour (fonctionnalités, langues, déploiement).
3. **todo.md** — à jour (racine et `php/todo.md`) : bugs, milestones, décisions.
4. **Manifest PWA** — `php/manifest.json` + `php/sw.js`, référencés par `php/header.php`
   (icônes PNG 192/512/180/152 + maskable).
5. **.gitignore** — à jour : `php/config/ftp-config.json` (identifiants FTP), résultats des
   tests de bots, `apk/keystore/`, `apk/build/`, `apk/dist/`, `*.log`, `*.bak`, IDE/OS.
6. **php/_SANDBOX/** — au minimum `arbo.bat` + `arbo.php` (arborescence via PHP CLI),
   `.htaccess` « deny all » (jamais servi en web). Les pages de test `_tmp_*` ne sont
   **jamais commitées ni uploadées** et sont supprimées en fin de chantier.
7. **.htaccess** — racine (`Options -Indexes`, blocage fichiers cachés, `todo.md`/`.md`/`.git`,
   redirect racine → `php/`) + `php/config/.htaccess`, `php/cache/.htaccess`,
   `php/_SANDBOX/.htaccess` « deny all ».
8. **Audit sécurité** — `install/AUDIT_SECURITE.md` : à re-vérifier après toute évolution
   sensible et à **re-dater à chaque version** ; sinon le signaler comme périmé.
9. **Doc déploiement** — `install/README.md` : URLs local/prod, procédure FTP via `php/admin.php`.
10. **Langues** — `lang/*.json` (fr, en, es, de, it, nl) alignés avec `available_langs` /
    `lang_meta` de `php/config/game-config.json` ; mêmes clés partout, placeholders
    `{player}`, `{minutes}`, `{increment}` inchangés.

## Règles dures

- Ne **jamais** committer : `php/config/ftp-config.json` (identifiants FTP), `*.log`,
  `apk/keystore|build|dist`, résultats de tests de bots, pages `_tmp_*`.
- Configuration applicative éditée **uniquement** via les JSON de `php/config/`.
- Déploiement production **uniquement** via le panel admin local (`php/admin.php`),
  jamais en FTP direct.
- Convention d'en-tête de fichier PHP : `<?php // /chemin/du/fichier.php`.
- Ne pas toucher aux configurations MySQL / XAMPP (voir `AGENTS.md` racine).
