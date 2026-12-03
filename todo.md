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
- restant : intégrer automatiquement les joueurs d un club depuis l open data FFE (alimente clubs.json) — ex: La Dame de Bellefontaine, Martinique

V1.8.3

- ~~UI : ajouter le Elo lors des parties en cours~~ ✅ *(label bot « Bot Niveau N ~ xxx Elo », chess-events.js + fallback content/content_mobile)*
- ~~son des coups, tchok/tchak en partie~~ ✅ *(sound-manager.js, Web Audio ; confirmé en partie réelle)*
- ~~bug tablette paysage : footer dépasse en bas~~ ✅ *(min-height 100dvh dans app.php ; confirmé sur tablette réelle)*
- ~~fix critique : bot niveaux 3 a 8 ne jouaient pas (LadderBot.js jamais chargé par app.php)~~ ✅ *(cba41d1)*
- ~~bug « le bot doit rejouer / ne joue pas » (L1-L3)~~ ✅ *(verrou promotion orphelin : validateGameState lève maintenant tout isPromoting sans modale en attente ; promotion bot résolue immédiatement (fin du délai 500 ms) ; handleBotTurn vérifie le changement de tour et retente 2x — validé diag headless L1 : 78 demi-coups sans blocage, promotion incluse)*
- ~~tablette : espace blanc entre la zone de jeu et le footer~~ ✅ *(app.php : html/body #f8f9fa → var(--site-background) ; responsive.css : échiquier toujours carré via container queries min(100cqw,100cqh) en >=992px, fallback conservé — vérifié headless 800x1280, 912x1368, 1024x768, 1280x800)*
- re equilibrer les levels entre eux — EN COURS
  - l1 contre lev supp pas necessaire car il joue en random
  - par contre l2 l3 etc, par difference de niveau : cible ~60/40 sur 200 parties min
  - on touche pas au level 16 pour le moment
  - baselines 200 parties (harnais headless php/_tmp_arena_headless.php, a supprimer en fin de chantier) : L2vL3 → L3 gagne 94 % (trop) ; L3vL4 → L4 68 % (OK) ; L4vL5 → L5 81 % (trop) ; L5vL6, L6vL7, L7vL8 : en cours
  - candidats : L2vL3 noise L3=160 → 93 %, 300 → 85 %, 450 → 75 % : le noise seul ne suffit pas, problème structurel (piste : renforcer Level_2.js) ; L3vL4 noise 3:160+4:90 → L4 62,6 % et 69,7 % sur 2 runs (variance ±7 pts → valider sur n=400) ; L4vL5 noise L5=200 : en cours
  - levier : noise (L3=110, L4=55, L5=130, L6=85, L7=50, L8=20), puis cascade sur L6/L7/L8 quand les baselines sortent

CONTRAINTE : les modifs de levels ne doivent pas affecter les storages de parties gagnees
des joueurs en ligne — OK par construction : `kchess.botTrainingProgress.v1` est indexé par
numéro de level uniquement (`{"3":{"white":true,"black":true,"random":true}}`), aucun hash
de config ni version de bot ; les réglages (noise, replyLimit...) n'invalident rien.

V2

Nom de domaine