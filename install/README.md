# Install & déploiement — kChess2025 (CharlyChess)

## Environnements

| Environnement | URL |
|---|---|
| Local (XAMPP) | `http://localhost/kChess2025/php/index.php` |
| Prod | `https://vinc.kinneri.com/charlychess` (code PHP dans `/charlychess/php`, langues dans `/charlychess/lang`) |

Déploiement : panel local `php/admin.php` (bouton « Déploiement FTP » en bas de la
page d'accueil, localhost + Desktop uniquement). Séquence : **mettre en attente →
uploader → retirer l'attente**. Les identifiants vivent dans `php/config/ftp-config.json`
(jamais versionné).

## Politique chmod (serveur Linux / prod)

Principe : **dossiers 755, fichiers 644, jamais 777**.

| Élément | Droits | Remarque |
|---|---|---|
| Dossiers (tous) | `755` | `find . -type d -exec chmod 755 {} +` |
| Fichiers (tous) | `644` | `find . -type f -exec chmod 644 {} +` |
| `php/cache/` | `770` ou `775` | écrit par PHP (cache FIDE) ; user web = propriétaire sur la plupart des hébergements mutualisés |
| `php/config/parties.json` | `664` | écrit par `parties_save.php` (localhost uniquement) |
| `php/config/ftp-config.json` | `600` | ne doit jamais être uploadé (exclu du panel) |
| `.htaccess` | `644` | jamais exécutable |

À la racine du site, après upload :

```bash
find . -type d -exec chmod 755 {} +
find . -type f -exec chmod 644 {} +
chmod 770 php/cache
chmod 664 php/config/parties.json
```

Sur XAMPP (Windows), chmod ne s'applique pas : les droits se gèrent au niveau
du dossier NTFS, rien à faire en local.

## Vérifications post-déploiement

1. `https://…/charlychess/php/index.php` s'affiche, la version en pied de page correspond.
2. **403** sur : `php/_SANDBOX/`, `php/config/`, `php/cache/` (les `.htaccess` deny all
   partent avec l'upload).
3. Aucun bouton « Stress Test » / « Déploiement FTP » visible depuis l'extérieur.
4. `fide.php?q=nom` renvoie du JSON (cache inscriptible).
5. Une partie contre un bot se lance et se joue (moteur JS chargé).
