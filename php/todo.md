bugs to fix

https://vinc.kinneri.com/charlychess


milestones

V1.7.5 ✅

- ~~ajouter size en ko des fichier ds arbo.bat~~ *(→ à faire dans `arbo.py`, pas dans `arbo.bat`)*
- ~~sur desktop, on voit pas icone random~~ ✅
- ~~icone blc noir ok~~ ✅
- ~~en haut a droite , un lettre R en rouge qui permet de reset les parties gagnées en noir blanc random~~ ✅
- ~~si level avec ces 3 parties differentes gagnées, cela debloque le level suivant~~ ✅ *(déjà en place)*
- ~~en human versus bot, un btn commencer
ca commencera plus automatiquement~~ ✅ *(V1.8.2 : écran « Démarrer la partie », gameActive=false tant que pas cliqué)*
- ~~btn parametres en bas a droite, que en mode localhost~~ ✅ *(gear bot-test-interface.js, chargé localhost uniquement)*
- ~~sur la home desktop, remonter la pertie gauche en haut , la zone avec le Slogan et l echiquier~~ ✅ *(cf. V1.7.6, align-items: start)*
- ~~arbo.bat, generer aussi ds le txt la date du fichier
ajouter , avant version barre vertical de separation| 
 Copy; LRDS 2025-this Y~~ ✅ *(arbo.php : date, `Version : x | Copy; LRDS 2025-Y`, tailles en Ko)*

V1.7.6 ✅

- ~~Sur home desktop et tablette, la partie gauche , avec
"La Dame de Bellefontaine
App Chess Club training
Les échecs,
progressivement.

La durée de la partie, en minutes, correspond au niveau choisi. 
" -> remonter tt le contenu au niveau du premier level de droite
cette colonne reste fixe si on scroll pour voir les levels~~ ✅
- ~~remonter le bloc "La Dame de Bellefontaine / Les échecs, progressivement. / La durée de la partie..." en haut de la page, desktop et tablette~~ ✅ *(V1.8.2 : `align-items: start` sur `.new-game-layout`)*

- ~~Lorsqu on on choisit une couleur random, par defaut, que btn rejouer avec random seulement
idem si choix blanc, ou noir~~ ✅ *(chess-events.js : le picker ne propose que la couleur choisie)*
- ~~icones couleur avec lesquel on a gagné, un peu plus visible~~ ✅ *(27px + état is-complete, commit ef36309)*

- ~~stress test n apparait que en localhost~~ ✅

- ~~Sur Home , langues panel ouvert, texte en vert cf color bord div~~ ✅

V1.8

- ~~pour Desktop tablette, marquer les cases , dans les cases
a b c d e f g h 1 2 3 4 5 6 7 8
pour Mobile, marquer les cases , si possible dans les cases
a b c d e f g h 1 2 3 4 5 6 7 8~~ ✅ *(chess-board-coordinates.css : dans les cases sur tous supports)*
- ~~a gauche de 0 , 1 dans la div panel ajouter le texte : profondeur
verifier la les traductions globales aussi~~ ✅ *(badge traduit `search_depth` + `search_depth_hint`, 4 langues)*

V1.8.1

- ~~faire une estimation en elo, des levels 1 a 8~~ ✅ *(game-config.json → `bots_elo` : badge `~ xxx Elo` dans l'accordéon des levels)*

V1.8.2

- ~~idealement levels 0 pas de elo ?~~ ✅ *(level 0 = humain, pas de badge)*
- ~~level 8 1400 elo !?~~ ✅ *(L8 = 1400 ; L16 = 1600)*

- ~/profile.php, garde les recherche en memoire storage , avec refresh possible, et ou delete possible~ ✅ *(historique `kchess.profile.searches` + delete/clear existants ; bouton refresh fiche ajouté)*

V1.8.2

- ~~Panel admin en local pour upload fichier en ftp, via config json~~ ✅ *(php/admin.php, localhost only, liste `sync` de config/ftp-config.json ; credentials gitignoreés)*
- ~~une page d attente, Genre site in release, le temps de l upload~~ ✅ *(marqueur MAINTENANCE posé/retiré par le panel → 503 "Site en cours de mise à jour" sur tous les points d'entrée)*

V1.8.3

- ~~r et D : moyen de retrouver sur Internet ts les joueurs d un club !?~~ ✅ *(R&D faite → docs/RD_CLUBS.md : FIDE = pas de champ club ; piste n°1 open data FFE (opendata.ffechecs.fr, api-ffe.chessxp.com) ; ECF clubs ; lichess team users / chess.com club members sans codes FIDE)*
- ~~sur profile : recherche par club et 4 pays des langues dispo~~ ✅ *(champ country dans config/clubs.json + filtre pastilles Tous/France/England/España/Deutschland en mode club, traduit pf_country_* )* 
- ~~intégrer automatiquement les joueurs d un club depuis l open data FFE (alimente clubs.json) — ex: La Dame de Bellefontaine, Martinique~~ ✅ *(V1.8.5 : carte « Import FFE — effectif d'un club » dans profile.php, localhost only ; sans clé API via echecs.asso.fr : POST ClubNom sur ListeClubs.aspx?Action=CLUB → FicheClub.aspx?Ref=n, puis ListeJoueurs.aspx?Action=JOUEURCLUBREF&ClubRef=n ; fusion par nom, n° de licence FFE stocké, code FIDE à compléter via l'éditeur ; ChessXP api-ffe.chessxp.com = 403 sans clé, documenté dans docs/RD_CLUBS.md ; validé : 40 licenciés importés dont 37 nouveaux)*

V1.8.4

- ~~UI : ajouter le Elo lors des parties en cours~~ ✅ *(label bot « Bot Niveau N ~ xxx Elo », chess-events.js + fallback content/content_mobile)*
- ~~son des coups, tchok/tchak en partie~~ ✅ *(sound-manager.js, Web Audio ; confirmé en partie réelle)*
- ~~bug tablette paysage : footer dépasse en bas~~ ✅ *(min-height 100dvh dans app.php ; confirmé sur tablette réelle)*
- ~~fix critique : bot niveaux 3 a 8 ne jouaient pas (LadderBot.js jamais chargé par app.php)~~ ✅ *(cba41d1)*
- ~~bug « le bot doit rejouer / ne joue pas » (L1-L3)~~ ✅ *(verrou promotion orphelin : validateGameState lève maintenant tout isPromoting sans modale en attente ; promotion bot résolue immédiatement (fin du délai 500 ms) ; handleBotTurn vérifie le changement de tour et retente 2x — validé diag headless L1 : 78 demi-coups sans blocage, promotion incluse)*
- ~~tablette : espace blanc entre la zone de jeu et le footer~~ ✅ *(app.php : html/body #f8f9fa → var(--site-background) ; responsive.css : échiquier toujours carré via container queries min(100cqw,100cqh) en >=992px, fallback conservé — vérifié headless 800x1280, 912x1368, 1024x768, 1280x800)*
- ~~re equilibrer les levels entre eux~~ ✅ *(option B retenue : noise L5 = 170 dans Level_5.js ; validé n=400 : L4vL5 → 70,7 % (base 80,8), L5vL6 → 65,7 % (base 60,0) ; rien de cassé, L6 domine toujours L5 ; L2vL3 = 93,8 fossé structurel depth 0 vs depth 2 assumé ; L16 intouchable, storages kchess.botTrainingProgress.v1 inchangés)*
  - l1 contre lev supp pas necessaire car il joue en random
  - MATRICE finale (en % de parties décisives gagnées par le level supérieur) :
    L2vL3 = 93,8 ; L3vL4 = 67,9 ; L4vL5 = 70,7 (n=400, noise L5=170) ; L5vL6 = 65,7 (n=400, noise L5=170) ; L6vL7 = 59,2 ; L7vL8 = 60,3
  - candidats écartés : noise L5=200 (cassait L5vL6 → 72,5) ; noise L4=90 (cassait L3vL4 → 53,4) ; anti_gaffe L2 (aucun effet) ; option C cascade (coût 6 h de runs, bots plus aléatoires partout, labels Elo à revoir)

CONTRAINTE : les modifs de levels ne doivent pas affecter les storages de parties gagnees
des joueurs en ligne — OK par construction : `kchess.botTrainingProgress.v1` est indexé par
numéro de level uniquement (`{"3":{"white":true,"black":true,"random":true}}`), aucun hash
de config ni version de bot ; les réglages (noise, replyLimit...) n'invalident rien.

V1.8.5 ✅

- ~~sur desktop et Tablette : mettre les pieces prises, sur la colonne de gauche~~ ✅ *(captured-pieces.js + captured-pieces.css ; hook capture dans move-executor.js (en-passant géré), reset à chaque nouvelle partie ; rangées Blancs/Noirs triées Q R B N P + avantage matériel +n ; traduit fr/en/es/de ; validé headless : exd5 → 1 bP.png côté Blancs, +1, zéro erreur console)*
- ~~re check securité~~ ✅ *(audit complet ; CRIT log_error.php = RCE publique corrigée (gated localhost + whitelist .json + htaccess anti-exec results/) ; .git en 404 ; project_analyzer.php gated local ; HTTP_HOST falsifiable remplacé par kchess_is_local() ; realpath upload FTP ; CURLPROTO_HTTPS ; JSON_HEX_* ; headers nosniff/frame/referrer ; session httponly+samesite ; vérifié curl)*
- ~~intégrer les joueurs d un club depuis la FFE~~ ✅ *(carte « Import FFE — effectif d'un club » dans profile.php, sans clé API : POST ClubNom → ListeClubs.aspx puis JOUEURCLUBREF&ClubRef ; validé La Dame de Bellefontaine : 40 licenciés, 37 nouveaux ; doc docs/RD_CLUBS.md)*
- version : game-config.json 1.8.5 (commits aee7710, a17b5df, af9f124)

V1.9 ✅

- ~~au niveau du texte pour mobile : "Parties locales, sans inscription", l icone transformee en I (informations), qui pointe sur une page Infos, vide pour le moment~~ ✅ *(newGame.php : bi-info-circle + lien vers php/infos.php ; page autonome « arrive bientôt » + retour accueil, gated maintenance)*
- ~~En version tablette Desktop, en haut a gauche de l icone profile~~ ✅ *(home-navbar-info dans newGame.php + profile.php, masquee en mobile >=768px only)*
- ~~lang trad a jour si necessaire~~ ✅ *(4 cles infos_* en fr/en/es/de ; version game-config.json 1.9)*
- panel admin upload : fichiers tout coches par defaut + identiques regroupes ligne repliée + boutons tout cocher/decocher + progression AJAX (barre, fichier en cours, journal injecte)
- re check deploy FTP : connexion OK, diff 172/172 identiques, 0 absent, 0 different ; prod v1.9 verifiee (infos.php, captured-pieces, lang infos_*, racine /charlychess/ 302 -> php/, log_error.php bloque) ; racine 403 corrigee (RedirectMatch 302 vers php/)
- CONTRAINTE respectee : aucun storage de parties gagnees touche — `kchess.botTrainingProgress.v1` et `kchess_training_progress` restent indexes par numero de level uniquement, aucun hash de config ni version ; le nettoyage localStorage (index.php?new) conserve selectedBotLevel + trainingProgress ; verifie sur les deploys 1.8.5 et 1.9

V1.9.1

- ~~PWA~~ ✅ *(manifest.json : version 1.9, id, lang fr ; icons 192 + 512 purpose any + 512 maskable ; sw.js déjà en place (fetch pass-through, aucun cache → aucun risque de déploy collé), enregistré depuis index.php et app.php)*
- ~~check manifest et icones si partage lien par whatsapp ou autres~~ ✅ *(icônes reconstruites depuis icon.svg : les anciens icon-192/512/favicon faisaient 100x100 réels → généré 512x512 via Edge headless puis GD bicubic → icon-512x512, icon-192x192 (purpose any), icon-180x180 + icon-152x152 NOUVEAUX (référencés par header.php mais 404 avant) ; index.php : meta OG (og:title/description/url/image 512 + dimensions) + twitter:card summary + theme-color, URLs absolues construites depuis l'hôte ; infos.php en noindex → pas d'OG ; validé headless local : 8 meta og/twitter rendues, manifest + 4 icônes en 200, JSON manifest valide ; version game-config.json 1.9.1 ; deploy prod à faire via panel, puis test partage WhatsApp sur https://vinc.kinneri.com/charlychess/)*
- deploy prod V1.9.1 effectué via panel (curl admin.php) : maintenance on → 6 fichiers (manifest.json, index.php, icon-512/192/180/152) → 0 échec → maintenance off ; prod vérifiée : manifest version=1.9 avec 3 icons, les 4 PNG aux vraies tailles (512/192/180/152 réels), 12 meta og/twitter sur la home ; branche V1.9 créée depuis V1.8.5 et publiée sur GitHub (V1.9.1 embarquée) ; RESTE : test réel partage WhatsApp + install PWA sur mobile
- test mobile WhatsApp/PWA : parfait (retour user)

V1.9.1 suite (UI)

- ~~UI : elo estimé sur la même ligne que profondeur, à sa gauche~~ ✅ *(newGame.php : wrapper .bot-meta-badges en haut à droite du bouton level — Elo puis Profondeur ; CSS .bot-search-depth dégagé de sa position absolue au profit du wrapper ; calcul $botElo remonté dans la boucle ; is-locked : profondeur toujours grisée, Elo toujours vert)*
- ~~info « level débloqué » quand les 3 victoires (blanc + noir + aléatoire) sont réunies~~ ✅ *(bot-training-progress.js : à la 3e victoire → toast #levelToast « Level N+1 débloqué ! » (trad level_unlocked) ; #levelToast CSS déplacé de newGame.css vers components.css pour être stylé aussi sur app.php ; + rappel permanent de la règle sur les levels verrouillés (.level-unlock-hint, trad unlock_hint, visible uniquement .is-locked))*
- ~~pièces prises sur mobile, entre la div timer et Coups~~ ✅ *(content_mobile.php : nouvelle carte .captured-strip-card entre la carte timer/trait et la carte Coups ; mêmes IDs que le desktop (capturedByWhite/Black + capturedAdvWhite/Black) donc captured-pieces.js fonctionne sans modification ; blancs à gauche, noirs à droite, séparateur central ; CSS dans captured-pieces.css)*
- ~~rejouer : le « Annuler » moche remplacé par un vrai bouton~~ ✅ *(chess-events.js showReplayColorPicker : btn-link nu → btn btn-outline-secondary pleine largeur avec icône bi-x-lg)*
- ~~traductions~~ ✅ *(3 nouvelles clés level_unlocked / unlock_hint / captured_title en fr/en/es/de dans lang/*.json ; JSON re-vérifiés valides)*
- vérifié : php -l OK (newGame.php, content_mobile.php) ; Edge headless : 9× bot-meta-badges + bot-elo + bot-search-depth sur la home, JS bot-training-progress.js + chess-events.js chargent sans erreur (BTP-OK PICKER-OK) ; mobile UA curl : strip présent avec les bons IDs

V1.9.1.1
- ~~UI, version mobile : coller les btn en haut, accueil rejouer etc ds une navbar, btns moins epais en y, height~~ ✅ *(content_mobile.php : la carte de boutons de la colonne de gauche remplacée par une navbar .game-topbar collée en haut (sticky top, z-index 1020, fond site-background, bordure basse) — Accueil / Rejouer / Tourner / Son sur une ligne ; boutons plus fins (padding .25rem, font .8rem) ; la colonne col-md-4 supprimée, échiquier col-12 à partir de md ; <576px le bouton Tourner reste en icône seule ; clés lang game_actions fr/en/es/de ; mêmes IDs donc JS inchangé ; vérifié headless UA mobile : topbar + échiquier + strip pièces prises, IDs uniques)*

V1.9.2

- ~~APK~~ ✅ *(apk/ : WebView natif compilé sans Gradle avec les outils déjà présents (Android Studio = JDK 25 + SDK build-tools 36, plateformes 35) — pas besoin d'installer Node/bubblewrap ; package com.lrds.charlychess v1.9.2 (versionCode 2), minSdk 24 / target 35, INTERNET ; MainActivity : WebView plein écran sur la prod, pas de barre d'adresse, liens externes (chess.com/lichess) ouverts dans le navigateur, back = history WebView, état sauvegardé en rotation ; icône = icon-512x512 ; signé avec keystore dédié apk/keystore/charlychess.keystore (gitignored, mots de passe dans apk/keystore/README.txt local, validité 30 ans) ; sortie apk/dist/charlychess-v1.9.2.apk (gitignored) ; build reproductible via bash apk/build.sh ; doc docs/RD_APK.md (méthode, rebuild, install, piste TWA/Play Store avec SHA-256 cert 15662290...70290) ; TWA écartée pour l'instant : assetlinks.json doit être à la racine du domaine (/.well-known/) inaccessible via notre FTP qui ne couvre que /charlychess/ ; install à tester : copier l'APK sur le téléphone, autoriser source inconnue)*

V1.9.3

- ~~new level, Human versus bot et vice et versa, à discuter ensemble~~ → clarifié : pouvoir jouer contre des humains sur chess.com / lichess depuis CharlyChess
- ~~bloc « Jouer en ligne » dans new game, choix du temps de la partie, infini possible~~ ✅ *(newGame.php : accordéon <details> .online-play après Chess960 — plateforme Chess.com / Lichess + cadences 1+0, 3+0, 3+2, 5+0 (défaut), 10+0, 15+10, ∞ (pas de pendule) ; bouton « Jouer sur X » ouvre un nouvel onglet : lichess.org/setup?time=M&increment=S (prérempli ; ∞ → lichess.org/setup), chess.com/play/online (pas de paramètre public → note affichée, le site retient le dernier réglage) ; JS inline autonome, aucun impact sur le handler des levels ; CSS .online-* dans newGame.css ; 6 clés lang online_* en fr/en/es/de ; validé headless : bloc rendu, label dynamique « Jouer sur Chess.com », php -l OK)*

V1.9.4

- ~~l1 +1s increment~~ ✅
- ~~l2 +2s etc~~ ✅
- ~~l15 + 15s~~ ✅
- ~~a partir de l16 +30s~~ ✅ *(chess-game-ui-timer.js : en mode bot, incrément = level (1→15), 30 dès le level 16, appliqué par switchTurn (code Fischer existant du mode humain) ; badge discret « +N s » injecté au-dessus des pendules dans la carte timer (desktop + mobile, même carte), absent en mode humain ; version game-config.json 1.9.4 ; vérifié headless : L1 → +1 s, L5 → +5 s, L16 → +30 s, mode human → 0 badge ; deploy prod 2 fichiers 0 échec, JS v1.9.4 servi en prod, home 200 — config 403 attendu, htaccess)*
- CONTRAINTE respectée : aucun storage touché — l'incrément ne change ni la durée de base (level = minutes, inchangée) ni kchess.botTrainingProgress.v1 / kchess_training_progress

V1.9.5
- ~~Tout refactorer en Rest Api !? est ce utile !?~~ → **Non, pas aujourd'hui** *(décision V1.9.7 : l'app est ~99 % client (logique échecs en JS) ; le serveur ne fait que proxy FFE + save parties + deploy FTP ; pas de comptes ni de client tiers, l'APK charge les mêmes pages — zéro gain visible pour un coût et un risque réels. Critères de déclenchement futurs : app mobile native consommant une API, comptes utilisateurs, API ouverte à des tiers)*

V1.9.6
- ~~Penses tu que tt refactorer en terme de fichiers a la racine, des sous dossiers !?~~ → **Pas avant V2, et partiellement** *(décision V1.9.7 : 18 PHP à la racine de php/ = gérable, le JS est déjà bien structuré ; déplacer maintenant casserait bookmarks + PWA installée (start_url/scope du manifest) + APK (URL en dur) pour un gain cosmétique. Fenêtre idéale = migration de domaine V2, ruptures absorbées par la migration ; règle d'or : les pages publiques (index, newGame, app, profile, infos) restent à la racine, seuls includes (php/inc/) et outils (php/tools/) bougent, avec 301)*

V1.9.7

- ~~SEO prep V2 : titles + meta description + canonical + robots~~ ✅ *(php/seo.php nouveau helper (canonical construit depuis l'hôte courant comme les OG V1.9.1 — migration de domaine sans édition) ; index.php + header.php (app.php) : title « CharlyChess — Les échecs, progressivement » (le « v1.9.4 » en title partait dans les résultats Google), meta description fr, robots index,follow, canonical sans query ; profile.php : noindex,follow (résultats dynamiques FFE, contenu dupliqué — décision) ; infos.php déjà noindex ; php -l OK ×4 ; vérifié local + prod : title/description/canonical/robots servis sur la home et app.php, noindex sur profile)*
- RESTE V2 (après achat du domaine) : robots.txt + sitemap.xml à la racine du domaine (hors de portée du FTP actuel, limité à /charlychess/ — même contrainte que assetlinks.json, cf. docs/RD_APK.md), soumission Google Search Console, redirections 301 vinc.kinneri.com → charlychess.com, maj manifest/PWA/APK

V2.0

Nom de domaine
maj meta pour recherche google etc, si nom de domaine , ce sera 
charlychess.com

V1.9.5 ✅

- ~~pièces prises : icônes groupées par type (2 pions superposés + chiffre 2, 3 max visibles), plus grosses, plus d'air sous le titre~~ ✅ *(captured-pieces.js stackHtml + captured-pieces.css --cap-size 30 px desktop / 28 px tablette portrait ; le bandeau mobile garde 16 px)*
- ~~incrément affiché par level dans l'accordéon de la home (badge « +N s » à côté de Elo et Profondeur)~~ ✅ *(newGame.php : L1-L15 = +level s, L16+ = +30 s, même règle que chess-game-ui-timer.js)*
- ~~desktop / tablette : colonnes jusqu'au footer, échiquier centré (même espace haut/bas), plus grand ; footer « © LRDS - 2025 - année » (desktop + mobile)~~ ✅ *(content.php : bloc <style> ≥768 px / ≥992 px, col-md-3/col-md-9 en tablette portrait ; content_mobile.php)*
- ~~mode joke : baleine bleue qui traverse l'échiquier (bulles + bâillement synthétisé)~~ ✅ *(dossier php/joke/ ; renommer en _joke = désactivé ; app.php ne la charge qu'en localhost → jamais en prod ni dans l'APK ; test rapide : &whale=1 ou Joke.whale())*
- ~~profile.php?view=me : recherche « mon profil », recherche joueur, recherche tournoi~~ ✅ *(joueurs_api.php + profile-games.js + lib_ffe.php ; parties lues dans php/joueurs/{codeFIDE}.json ; import d'un tournoi FFE par n° ou lien, localhost only ; nettoyage des fichiers de test via cleanup.php)*

V1.9.6 ✅

- ~~page Infos finalisée, traduite fr / en / es / de~~ ✅ *(infos.php autonome : à quoi sert l'appli, les 16 niveaux, déblocage, modes, outils de partie, profil/club, données locales, installation ; noindex conservé ; V1.9.7 : textes déplacés dans lang/*.json, clé `infos_page`)*
- règle APK : l'APK charge la prod (WebView) → rien à recompiler pour les évolutions du site ; ne JAMAIS déployer php/joke/ (hors liste sync de ftp-config.json)

V1.9.7 ✅ (langues)

- ~~italien + néerlandais~~ ✅ *(lang/it.json, lang/nl.json ; clés identiques aux 4 autres langues ; game-config.json : available_langs + lang_meta it/nl)*
- ~~icônes drapeaux (les emoji s'affichent « FR/EN » sous Windows)~~ ✅ *(php/img/flags/{fr,gb,es,de,it,nl}.svg + php/lang-flags.php : kchess_flag_html() ; sélecteur newGame.php, profile.php et nav infos.php ; EN = gb.svg)*
- ~~textes de la page Infos dans lang/*.json (clé infos_page) ; clé `sound` ajoutée dans les 6 langues~~ ✅

RESTE À FAIRE

Déploiement / vérifs
- deploy prod V1.9.6 via le panel admin (app.php, newGame.php, content.php, content_mobile.php, infos.php, config/game-config.json, captured-pieces.js/.css) puis vérifier prod + APK ; exclure php/joke/ du panel (liste des exclusions : comme cache/ et _SANDBOX/)
- nouvelle langue 100 % automatique : faire lire lang/*.json par config-loader.php (aujourd'hui : available_langs de game-config.json + lang/xx.json + img/flags/xx.svg) ; relecture IT/NL par un locuteur natif
- manifest.json : champ version à aligner (cosmétique)
- vérifier sur tablette réelle (portrait + paysage) : colonnes, échiquier, pièces prises, noms des joueurs en haut de l'échiquier (si mal placés : regarder chess-board-base.css / layout.css)
- profil : installer profile-games.js, tester l'import du tournoi 74138 ; lancer cleanup.php (supprime ffe_raw, fide_raw, fix_ffe_cert, fide_games, get_opponents.py, cacert.pem.bak) ; retirer l'appel mort à fide_games.php dans profile-me.js (bindSyncGames, remplacé par profile-games.js)
- php/joueurs/ contient des noms de joueurs (dont des enfants) : rester en .htaccess « deny », localhost uniquement, ne pas déployer ni versionner (ajouter au .gitignore)

Bots / objectif pédagogique (cf. consignes du projet)
- créer les levels 9 à 15 (profondeur 2 ou plus) : il n'existe aujourd'hui que Level_1 à 8 et Level_16
- objectif : niveau 16 ≈ 1200 Elo minimum (estimation actuelle bots_elo : L16 = 1600, à vérifier par stress test)
- schémas de process par level : docs/BOTS_DECISION_FLOWS.md couvre 1-6 et 16 → ajouter 7, 8 puis 9-15 ; à terme un « level test graphique » où l'on branche les méthodes (Bot_Process.php)
- lang : titres/descriptions des bots 7 et 8 manquants (bot_7, bot_8) ; bots_clock du game-config.json n'est plus utilisé (la durée = level, l'incrément = règle du timer) → nettoyer ou supprimer
- ne pas casser les storages kchess.botTrainingProgress.v1 (indexé par numéro de level uniquement) ; level 16 intouchable

Profil / parties
- FIDE ne publie ni liste de parties ni date d'inscription (repère utilisé : 1er mois de classement) → rien à faire côté FIDE
- recherche d'un tournoi par nom sur toute la FFE (liste du comité 9D) : non faite, il faut un exemple de ListeTournois.aspx (mode=liste à ajouter dans ffe_raw.php avant son nettoyage)
- option : ajouter Lichess comme autre source dans le même JSON joueur ; rejouer une partie (nécessite les coups/PGN, absents des pages FFE)

V2.0 — nom de domaine (charlychess.com)
- acheter le domaine ; robots.txt + sitemap.xml + .well-known/assetlinks.json à la racine (hors de portée du FTP actuel limité à /charlychess/)
- redirections 301 vinc.kinneri.com → charlychess.com ; Google Search Console
- maj manifest / PWA (start_url, scope), URL en dur dans l'APK → recompiler l'APK (bash apk/build.sh) ; TWA/Play Store possible une fois assetlinks.json en place (cf. docs/RD_APK.md)
- refactor des fichiers racine (php/inc/, php/tools/ + 301) seulement à cette occasion (décision V1.9.6)
- prévoir au changement de domaine : ^wa (carte de partage WhatsApp og/twitter à re-tester sur charlychess.com), manifest (start_url, scope, version) et APK (URL en dur → recompiler via bash apk/build.sh)
