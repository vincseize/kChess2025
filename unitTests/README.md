# /unitTests — tests unitaires PHPUnit (CharlyChess)

PHPUnit 11 en phar autonome (pas de Composer) : `phpunit.phar`.

## Lancer les tests (à la racine du projet)

```bat
C:\xampp\php\php.exe unitTests\phpunit.phar -c unitTests\phpunit.xml
```

Version lisible : ajouter `--testdox`.

## Structure

- `phpunit.xml` — config PHPUnit (bootstrap + suite `tests/`)
- `tests/bootstrap.php` — charge `php/config-loader.php` et `php/local-only.php` ; helper `kchess_test_json()`
- `tests/ConfigTest.php` — game-config.json (version semver, langues, couleurs hex), langue préférée,
  repli des traductions (langue → fr → clé), variables CSS du thème
- `tests/LangTest.php` — `/lang/*.json` : mêmes clés que `fr.json`, aucune valeur vide
- `tests/LocalOnlyTest.php` — `kchess_is_local()` (localhost, IP distante, hôte étranger, en-têtes proxy)
- `tests/ClockTest.php` — pendule : chaque `getElementById` de `chess-clock.js` existe dans `clock.php`,
  presets valides / uniques / libellés cohérents, son et assets présents
- `tests/DataFilesTest.php` — JSON de données valides, `ftp-config.json` gitignoré, exclusions de
  déploiement (exemple), dossiers sensibles protégés par `.htaccess`, fichiers `Level_X.js` présents

## Notes

- Aucun fichier du projet n'est modifié par les tests ; le vrai `ftp-config.json` (secrets) n'est jamais lu.
- Hors déploiement : la liste `sync` n'envoie que `php/` et `lang/`. Interdit au web (`.htaccess`).
- `.phpunit.cache/` est dans le `.gitignore`.
- Les tests de bots (navigateur) restent dans `php/js/kchess/bots/unitTests/` (Bot_vs_Bot, Bot_Process).
- VS Code peut souligner `TestCase` / `assert…` : l'extension PHP ne lit pas l'intérieur du phar.
