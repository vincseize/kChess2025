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
