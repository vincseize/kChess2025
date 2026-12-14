# R&D — APK CharlyChess (V1.9.2)

## Méthode retenue : WebView natif, sans Gradle

Compilé directement avec les outils déjà présents sur la machine
(Android Studio installé = JDK 25 + SDK Android avec build-tools 34/35/36
et plateformes 34–37). Aucune installation supplémentaire nécessaire.

### Pourquoi pas une TWA (bubblewrap) ?

- bubblewrap exige Node + ~500 Mo de téléchargements Gradle ;
- surtout, une TWA doit prouver la propriété du domaine via
  `https://vinc.kinneri.com/.well-known/assetlinks.json` — fichier à la
  **racine du domaine**, alors que notre FTP ne couvre que `/charlychess/`.
  Sans ce fichier, la TWA affiche une barre d'URL Chrome Custom Tab.
- La piste TWA reste ouverte pour une publication Play Store
  (empreinte SHA-256 du certificat conservée, voir plus bas).

## Contenu de `apk/`

| Fichier | Rôle |
|---|---|
| `AndroidManifest.xml` | package `com.lrds.charlychess`, versionCode/Name, minSdk 24, targetSdk 35, permission INTERNET |
| `java/com/lrds/charlychess/MainActivity.java` | WebView plein écran sur `https://vinc.kinneri.com/charlychess/php/` ; liens externes (chess.com, lichess) ouverts dans le navigateur ; bouton back = history WebView ; état sauvegardé en rotation |
| `res/mipmap-xxxhdpi/ic_launcher.png` | icône (copie de `php/img/icon-512x512.png`) |
| `build.sh` | chaîne de build complète reproductible |
| `keystore/` | **gitignored** — keystore de signature + README local (mots de passe) |
| `build/`, `dist/` | **gitignored** — artefacts de build |

## Rebuild

```bash
bash apk/build.sh
# → apk/dist/charlychess-vX.Y.Z.apk
```

`build.sh` copie aussi l'APK dans `php/download/charlychess.apk` (V1.9.12) :
c'est le fichier téléchargé depuis la page **Profil → Installer l'application**,
envoyé en prod par le panel admin comme le reste de `php/`
(`php/download/.htaccess` : type MIME APK + téléchargement en pièce jointe).

## Installation sur Android

1. Page **Profil** → « Télécharger l'APK » (ou copier `apk/dist/charlychess-vX.Y.Z.apk`
   sur le téléphone : câble, mail, WhatsApp…).
2. Ouvrir le fichier → autoriser « installer depuis cette source ».
3. L'app se lance en plein écran sur le site, pas de barre d'adresse.

## iOS

Pas d'APK équivalente : une app iOS exige un Mac + Xcode, un compte Apple
Developer (99 $/an) et une distribution App Store / TestFlight (pas d'installation
de fichier comme sur Android). La page Profil indique donc l'installation PWA :
Safari → Partager → « Sur l'écran d'accueil » (icône + plein écran).

Pour une mise à jour : rebuild avec versionCode+1 dans `AndroidManifest.xml`,
même keystore obligatoire (sinon désinstallation requise).

## Pour plus tard : publication Play Store (TWA)

1. Générer l'APK TWA avec bubblewrap (installer Node) en réutilisant
   `https://vinc.kinneri.com/charlychess/php/manifest.json`.
2. Servir `/.well-known/assetlinks.json` à la racine du domaine avec :
   - l'empreinte SHA-256 du certificat :
     `1566229074b93445db159897fc29837505ba83c93387f653777ac200e5870290`
   - le package `com.lrds.charlychess`.
3. Compte Google Play Developer (25 $ une fois) + review.
