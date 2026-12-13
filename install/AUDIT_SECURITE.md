# Audit de sécurité — CharlyChess (kChess2025)

*Audit statique du code : fichiers sensibles, secrets, exposition web, déploiement FTP,
surface d'attaque des endpoints PHP. Périmètre : V1.9.7, ré-exécuté le 2026-12-12.*

## Synthèse

Application ~99 % client (logique échecs en JS, état en `localStorage`) : **pas de base
de données, pas de comptes utilisateurs, pas d'upload de fichiers**. Surface serveur très
réduite : 18 pages PHP + 2 endpoints JSON. Aucune vulnérabilité critique détectée.
Points de vigilance documentés en fin de rapport.

## 1. Secrets & configuration — ✅ Correct

- `php/config/ftp-config.json` (identifiants FTP) est **gitignoré** (vérifié :
  `git check-ignore` → oui) et **exclu de la synchro FTP** (`ftp-config.json` dans la
  liste `exclude` de la `sync` de `php/admin.php`). Le format de référence est
  `php/config/ftp-config.example.json` (valeurs factices).
- `php/config/.htaccess` « deny all » : aucun `config/*.json` servi en web
  (vérifié en prod : 403 attendu). Même protection pour `php/cache/` et `php/_SANDBOX/`.
- Aucun mot de passe / clé en dur dans le code PHP/JS versionné.

## 2. Fichiers sensibles & serveur — ✅ Correct

- `.htaccess` racine : `Options -Indexes`, `DirectoryIndex`, blocage des fichiers cachés
  (`^\.`), `RedirectMatch 404` sur `.git`, `Require all denied` sur `todo.md`, `*.md`,
  `*.py`, `*.bat`, redirection racine → `php/`.
- En-têtes de sécurité : `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`,
  `Referrer-Policy` (`.htaccess` racine, `mod_headers`).
- Pages de test `_tmp_*` : jamais commitées (convention `AGENTS.md`), jamais uploadées
  (exclusion `_tmp_*` dans `ftp-config.json`), supprimées en fin de chantier.

## 3. Endpoints PHP — ✅ Correct

| Endpoint | Protection |
|---|---|
| `php/admin.php` | localhost uniquement (`kchess_is_local()` : `REMOTE_ADDR` 127.0.0.1/::1 + host localhost, refuse derrière proxy via `X-Forwarded-For`), Desktop uniquement (UA mobile → 403), contrôle d'origine POST (Origin/Referer doit être localhost) |
| `php/parties_save.php` | localhost uniquement (403 sinon), POST uniquement, entrées nettoyées (`trim`, `preg_replace`, `mb_substr` borné), écriture à chemin fixe `config/parties.json` — aucune entrée utilisateur dans le chemin |
| `php/fide.php` | relais serveur vers `lichess.org/api/fide` (JSON public sans clé) ; paramètres `id`/`q` passés à l'API amont, jamais dans un chemin ni du HTML ; cache 24 h dans `php/cache/fide/` (hors web) |
| `php/project_flow_mapper.php` | gated `kchess_is_local()` (outil de dev, utilisable en local seulement) |
| `php/config-loader.php`, `content*.php`, pages publiques | lecture de JSON de config / `lang/`, rendu échappé ; pas d'écriture |

- Marqueur `MAINTENANCE` : posé/retiré uniquement par le panel admin local ; tant qu'il
  existe, `kchess_maintenance_gate()` renvoie 503 sur tous les points d'entrée.

## 4. XSS / CSRF / injections — ✅ Non applicable ou correct

- Pas de base de données → aucune injection SQL possible.
- Pas de comptes ni de sessions applicatives → pas de CSRF côté serveur à valider
  (le panel admin vérifie en plus l'origine des POST).
- Sorties JSON : `json_encode` + `X-Content-Type-Options: nosniff` sur les endpoints.
- Données utilisateur (recherches FIDE, parties locales) restent côté client
  (`localStorage`) ou dans des JSON à chemin fixe.

## 5. Déploiement FTP — ✅ Correct, résidu constaté en prod

- Upload **uniquement** via `php/admin.php` (jamais en FTP direct), liste `sync`
  fermée (`php/` → `/`, `lang/` → `/../lang/`), exclusions codées (`_SANDBOX/`,
  `cache/`, `admin.php`, `project_flow_mapper.php`, `config/ftp-config*.json`,
  résultats de tests, `_tmp_*`). Le marqueur `MAINTENANCE` encadre le transfert.
- **Résidu constaté le 2026-12-12 sur le serveur** (anciens transferts manuels, hors synchro) :
  `php/config/ftp-config.json` (vrai mot de passe), `php/admin.php`,
  `php/project_flow_mapper.php`, `php/_SANDBOX/`, `php/cache/`,
  `js/.../unitTests/results/` présents bien qu'exclus. Tous sont soit bloqués en web
  (403), soit réservés localhost — mais à **supprimer côté FTP** (voir `install/README.md`).

## 6. Points restants à surveiller (faibles)

| # | Recommandation | Criticité |
|---|---|---|
| 1 | Supprimer du serveur distant les fichiers exclus mais encore présents (cf. §5), notamment `config/ftp-config.json` avec le mot de passe en clair. | Moyenne (procédure) |
| 2 | FTP sans TLS (`ssl: false`, port 2521) : activer FTPS si l'hébergeur le permet, et renouveler le mot de passe FTP s'il a transité en clair. | Moyenne (procédure) |
| 3 | Serveur distant sous Windows : les `.htaccess` « deny all » sont la seule barrière web pour `config/`, `cache/`, `_SANDBOX/` — les re-vérifier (403) après chaque déploiement. | Faible |
| 4 | `kchess_is_local()` basé sur `REMOTE_ADDR` + Host : correct en direct, à compléter derrière un éventuel proxy (déjà partiellement couvert par le refus de `X-Forwarded-For`). | Faible |
| 5 | Audit **dynamique** (pentest réseau, TLS, versions Apache/PHP) non réalisé — à faire avant une ouverture plus large. | Infos |

## 7. Ce que cet audit ne couvre pas

- Le code JavaScript client en détail (moteur d'échecs, bots) — audité séparément dans
  `docs/AUDIT_BOTS.md`.
- L'APK Android (`apk/`, WebView sur la prod) — voir `docs/RD_APK.md`.
- Les scripts CLI de `php/_SANDBOX/` (inaccessibles au web).
