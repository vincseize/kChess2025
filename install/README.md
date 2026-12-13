# install/

Documentation d'installation et de déploiement du projet **CharlyChess**.

## URLs de l'application

| Environnement | URL | Notes |
|---|---|---|
| Local (dev) | `http://localhost/kChess2025/php/` | XAMPP sur le poste dev (Apache, htdocs) |
| Distant (prod) | `https://vinc.kinneri.com/charlychess/` | hébergement mutualisé, dossier `/charlychess` |

La racine du dossier déployé renvoie vers l'app (`RedirectMatch 302 → php/`, cf. `.htaccess`
racine) : l'URL prod s'ouvre directement sur `php/`.

## Lancer en local

1. Cloner le dépôt dans `htdocs` de XAMPP.
2. Démarrer Apache depuis le XAMPP Control Panel.
3. Ouvrir `http://localhost/kChess2025/php/`.

Aucune base de données ni installation de dépendance : l'app est PHP + JavaScript +
`localStorage` navigateur (voir `README.md` racine).

## Déploiement production (FTP via le panel admin local)

Le déploiement se fait **uniquement** via `php/admin.php` (localhost + Desktop uniquement,
contrôles en PHP dans `php/local-only.php`) :

1. Le panel teste la connexion FTP puis pose le marqueur `MAINTENANCE` sur le serveur
   distant (page d'attente 503 « Site en cours de mise à jour » sur tous les points d'entrée,
   via `kchess_maintenance_gate()`).
2. Il upload les fichiers cochés selon la liste `sync` de `php/config/ftp-config.json` :
   - `php/` → `/charlychess/php/`
   - `lang/` → `/charlychess/lang/`
3. Il retire le marqueur `MAINTENANCE`.

**Identifiants FTP** : `php/config/ftp-config.json` (gitignoré, jamais versionné — voir
`php/config/ftp-config.example.json` pour le format). Le panel refuse de tourner sans.

**Exclusions de synchronisation** (dans `ftp-config.json`) : `_SANDBOX/`, `cache/`,
`admin.php`, `project_flow_mapper.php`, `config/ftp-config.json`,
`config/ftp-config.example.json`, `js/kchess/bots/unitTests/results/`, `_tmp_*`.

⚠️ Ces exclusions empêchent les **nouveaux** uploads, mais des fichiers déposés par
d'anciens transferts manuels peuvent rester sur le serveur. Après vérification, les
supprimer à la main côté FTP (voir « Vérifications post-déploiement »).

## Vérifications post-déploiement

1. `https://vinc.kinneri.com/charlychess/php/config/game-config.json` et tout
   `php/config/*.json` → **403** (`php/config/.htaccess` « deny all »).
2. `php/_SANDBOX/` et `php/cache/` → **403**.
3. La version affichée (footer / `game-config.json`) correspond à la version locale.
4. `https://vinc.kinneri.com/charlychess/` → redirection 302 vers `php/`, home en 200.
5. Pas de marqueur `MAINTENANCE` oublié à la racine de `php/`.
6. `lang/` distant à jour : `fr en es de it nl` (6 fichiers), cohérent avec
   `available_langs` de `game-config.json`.

## Droits fichiers (chmod)

Le serveur distant tourne sous **Windows** (XAMPP-like) : PHP ne connaît pas les vrais
droits Unix, aucun chmod n'est donc requis ni applicable. Les fichiers déposés par FTP
arrivent avec les droits par défaut du serveur, suffisants. La protection des dossiers
sensibles repose sur les `.htaccess` « deny all » (points 1–2 ci-dessus), pas sur les droits.

## Nettoyage conseillé du dossier distant `/charlychess`

Constats lors de l'audit du 2026-12-12 (dossier FTP distant) :

- `php/config/ftp-config.json` **avec le vrai mot de passe** est présent sur le serveur
  (bloqué en web par le 403, mais à supprimer — il ne doit jamais y être) ;
- `php/admin.php`, `php/project_flow_mapper.php`, `php/_SANDBOX/`, `php/cache/`,
  `js/kchess/bots/unitTests/results/` sont présents (exclus de la synchro mais déposés
  par d'anciens transferts) ;
- `install/AGENTS.md` distant contient une ancienne version polluée (références à un
  autre projet) — à remplacer par la version locale corrigée ou à supprimer ;
- `lang/` distant ne contient que 4 langues (it/nl manquantes) et `game-config.json`
  distant est en `1.9.6` (locale : `1.9.7`) → déployer la V1.9.7 via le panel.
