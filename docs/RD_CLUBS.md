# R&D V1.8.3 — Retrouver tous les joueurs d'un club

Question de départ : depuis le profil, retrouver sur Internet **tous les joueurs d'un club**
(ex. : La Dame de Bellefontaine, Martinique), avec leur code FIDE pour afficher la fiche.

## Constat clé : la FIDE ne connaît pas les clubs

La recherche avancée ratings.fide.com (`advanced_search.phtml`, vérifié le 03/12) ne propose
que : type de rating (standard/rapid/blitz), pays, titre, année de naissance, fourchette Elo,
genre. **Aucun champ club.** Les listes téléchargeables (`download_lists.phtml`) n'en ont pas
non plus : les fichiers mensuels contiennent nom, fédération, titres, Elo, âge — pas d'affiliation.

Conclusion : **impossible de passer par la FIDE directement** pour un effectif de club.

## Pistes par pays (les 4 langues de l'app)

| Fédération | Données clubs | Accès programmatique | Code FIDE |
|---|---|---|---|
| **FRA — FFE** | Open data officiel : https://opendata.ffechecs.fr/ (licences, clubs) ; annuaire sur echecs.asso.fr. API REST non officielle : https://api-ffe.chessxp.com/ (Elo, licences, clubs, sans scraping) | Oui — la meilleure piste. La Martinique dépend de la FFE (Ligue) | Oui, dans les données licences |
| **ENG — ECF** | https://rating.englishchess.org.uk/clubs — ~3300 clubs, chaque club liste ses membres avec ratings ; recherche par nom de club | Scraping HTML possible (pas d'API officielle documentée) | Oui (code ECF + FIDE sur les profils) |
| **ESP — FEDA** | Site feda.org ; les effectifs sont gérés par les fédérations autonomes, pas d'open data central | Non trivial | Partiel |
| **GER — DSB** | Sport-Admin/ZPS côté fédération, rien de public | Non | — |

## Hors fédérations

- **Lichess API** : `GET /api/team/{teamId}/users` renvoie tous les membres d'une team
  (NDJSON, gratuit, sans clé). Mais une team lichess est une communauté en ligne, pas un
  club réel, et il n'y a pas de code FIDE dedans.
- **Chess.com PubAPI** : `GET /api/club/{url-id}/members` (listes all-time/monthly/weekly).
  Même limite : pseudos, pas de code FIDE ; certains clubs renvoient 404 sur /members.
- « SharlyChess » : pas d'API connue sous ce nom (probablement confusion avec chess.com).

## Recommandation

1. **France d'abord** (couvre le besoin immédiat, Martinique incluse) : s'appuyer sur
   l'open data FFE (`opendata.ffechecs.fr/licences`) ou l'API non officielle
   `api-ffe.chessxp.com` pour, à partir d'un nom de club, récupérer la liste des licenciés
   avec code FIDE, et alimenter `php/config/clubs.json`.
2. **Angleterre ensuite** : scraping de rating.englishchess.org.uk/clubs si besoin.
3. **Lichess/Chess.com** : utile pour lier un club à des comptes en ligne, pas pour
   construire l'effectif FIDE. À écarter pour ce besoin.
4. En attendant l'intégration : la recherche par club du profil filtre désormais sur les
   4 pays des langues dispo (champ `country` de `config/clubs.json`), et chaque club reste
   éditable à la main.

## Ce qui est déjà implémenté (V1.8.3)

- `config/clubs.json` : champ `country` (code fédération FIDE) + aide mise à jour.
- Profil, mode club : pastilles de filtrage Tous / France / England / España / Deutschland,
  traduites (clés `pf_country_*`), visibles uniquement en mode club ; la recherche relance
  le filtrage.
- Lien vers la recherche avancée FIDE conservé (utile par pays/joueur, pas par club).

## Import par page tournoi FFE (V1.8.3, implémenté)

- Le site echecs.asso.fr répond à un GET curl simple avec un User-Agent navigateur
  (le blocage « automated access » ne concerne pas curl) ; charset UTF-8 déclaré.
- La page « Liste des participants » (`Resultats.aspx?URL=Tournois/Id/xxx/xxx&Action=Ls`)
  contient un tableau par joueur : colonnes Nr / (vide) / Nom / Elo / Cat. / Fede / Ligue /
  Club. Le parsing détecte la ligne d'en-tête pour trouver les index de « Nom » et « Club ».
- Implémenté dans `php/profile.php`, section locale « Clubs — édition locale »
  (visible uniquement sur localhost) :
  1. carte **Éditeur des clubs** (transférée depuis admin.php) : collage d'une liste
     « Nom, code FIDE » ou d'un CSV, séparateurs `,` `;` ou tabulation, en-tête optionnel,
     fusion (par code FIDE) ou remplacement ;
  2. carte **Import FFE — page tournoi** : on colle l'URL de la liste des participants,
     le serveur fetch + parse, puis aperçu des clubs trouvés (checkbox par club, nombre
     de joueurs) ; on choisit le pays (FRA/ENG/ESP/GER) et on ajoute : les nouveaux clubs
     sont créés dans `config/clubs.json` (id = slug), les joueurs existants (même nom
     normalisé) sont conservés avec leur code FIDE, les joueurs importés n'ont pas de code
     FIDE (à compléter ensuite via l'éditeur) ;
  3. les POST sont gardés par une vérification d'origine (Origin/Referer localhost).
- Repli SSL : si la config CA de XAMPP est absente (`SSL certificate problem`), le fetch
  repart sans vérification (outil local uniquement).
- Flux de travail validé de bout en bout avec le tournoi 74370 (Martinique) : 6 clubs
  détectés (Arsenal, Echecs Anlè Moun, La Dame de Bellefontaine, La Tour de Pierres,
  Le Roi Saléen, Metz Benko...), création de clubs + fusion joueurs OK.
- Reste possible : la recherche de membres par « Code du Club » sur Joueurs.aspx
  (POST ASP.NET WebForms avec __VIEWSTATE/__EVENTVALIDATION) — non implémenté ; la voie
  page tournoi couvre déjà le besoin (les joueurs d'un club apparaissent dans ses
  tournois).
