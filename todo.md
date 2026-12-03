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
- ~~éditeur des clubs dans profile (pas admin)~~ ✅ *(section locale « Clubs — édition locale » sur profile.php, localhost only : collage liste/CSV, fusion par code FIDE ou remplacement)*
- ~~import joueurs via parsing page tournoi FFE (echecs.asso.fr)~~ ✅ *(URL liste des participants → fetch+parse (UA navigateur, repli SSL) → aperçu clubs cochés + pays → ajout en dur dans clubs.json ; validé tournoi 74370 Martinique, 6 clubs)*
- restant : recherche membres par « Code du Club » sur Joueurs.aspx (POST WebForms __VIEWSTATE, non implémenté — la voie page tournoi couvre déjà le besoin)
- ~~bug tablette paysage (partie bot) : sticky footer dépasse en bas, pas de scroll~~ ✅ *(V1.8.3 : `min-height: 100dvh` + flex column sur body dans app.php ; à confirmer sur tablette réelle)*
- ~~option son pour les parties en cours, tchok/tchak quand une pièce bouge~~ ✅ *(V1.8.3 : sound-manager.js — synthèse Web Audio, pas de mp3 ; move = tchok 1800Hz, capture = tchak ; toggle #soundToggle dans les actions, ON par défaut, persisté localStorage `kchess.sound`, traduit `sound` 4 langues ; hooké sur move-executor : coup, promotion, roque chess960)*
- idée : page profile sur 3 colonnes, joueurs/clubs à droite (à trancher)

V2

Nom de domaine