# Journal de bord individuel (exemple rempli)

**Nom et prénom :** TOLOTRY Ny Avo Sedra Niaina
**Numéro étudiant :** ET004141
**Binôme avec :** RAKOTONIAINA Harison Mahery  (ETU004546)


## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 12h44 | 1 | Controle des dates (R1) | `163639f` | `2027-02-30` refusee, depart = arrivee refuse | Un refus de date invalide seul s'affiche |
| 2 | 18/12 12h52 | 1 | Controle de capacite (R3) | `5915ec9` | Ylang 2 adultes + 1 enfant : refuse ; bungalow inexistant : refuse | 2 enfants = 1 place (arrondi superieur) |
| 3 | 18/12 13h03 | 1 | Controle de duree et d'adulte (R4) | `0414a46` | 30 nuits acceptees, 31 refusees, 0 adulte refuse | Les refus de duree et d'adulte se cumulent |
| 4 | 18/12 13h16 | 1 | Sejour::evaluer et route POST /devis | `6d0d87a` `d727e8e` | 6 cas du niveau 1 via curl : capacite, occupe, fermeture, libre | La dispo n'est controlee que si la demande est valide |
| 5 | 18/12 13h37 | 2 | Coefficient de saison (R5) | `0b8e87a` | 12 bornes testees : 15 juillet, 15 sept, 15 dec, 5 jan, 1er mai | Code fait a la main ; la saison ne depend pas de l'annee (comparaison MM-JJ) |
| 6 | 18/12 13h48 | 2 | Prix d'une nuit, week-end, detail nuit par nuit (R6) | `59c647f` `833918f` | 3 prix du sujet + 5 sous-totaux (A, B, E, F, H) tous exacts | Arrondi en entiers : intdiv(... + 5000, 10000) |
| 7 | 18/12 14h05 | 2 | Periode de Noel, haute saison, sejour minimal (R7) | `402ad37` `a4ef942` `b0b3f2b` | 5 cas : 24-27 dec = 5, 14-16 juil = 3, 20-23 dec = 3, fevrier = 1 | Code fait a la main, sans IA ; l'exigence la plus forte s'applique |
| 8 | 18/12 14h15 | 2 | NOTES.md : cas limites, questions 1/5/6, table annulation | `97aa2f5` | - | 5 cas limites decrits avec leur verification |
| 9 | 18/12 14h19 | 2 | Integration : controle du sejour minimal dans Sejour::evaluer | `ebe2ba8` | 4 cas via curl : Vanille 24-27 dec refuse (5 min), 14-16 juil refuse (3 min), 20-23 dec accepte | Le controle R7 suit la validation, avant la dispo |
| 10 | 18/12 15h20 | 3 | Penalite d'annulation hors haute saison (R13) | `b929f99` `c1e355b` | 3 cas Rakoto exacts : 14 j = 0 %, 7 j = 30 % (136 800), 5 j = 70 % (319 200) | Exemple demande a Claude, code ecrit par moi ; R14 (seuils doubles) a faire |
| 11 | 18/12 15h48 | 3 | Seuils doubles haute saison (R14), annulation logique, route /annuler | `e43b1d8` `56da1e5` | 4 cas Vanille aout exacts + 3 regression Rakoto ; annulation #3 = 30 %, 3 refus verifies, route curl OK | R14 code a la main puis bloque, correction par l'IA ; jamais de DELETE |
| 12 | 18/12 16h19 | 3 | Bonus B : declencheur SQL anti-chevauchement | `5f1e45c` | 2 INSERT directs : chevauchement refuse (CHEVAUCHEMENT), sans chevauchement passe | Petite erreur de logique dans le trigger, corrigee avec l'aide de l'IA  |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `e30d75e` | Requete unique avec UNION ALL (reservations + fermetures), parametres lies, bornes strictes : correct ; le parametre ignorerId est bien prevu pour la modification de sejour | - |
| 2 | `7e20c99` | Devis::calculer utilise bien Saisons::detailNuits et contientHauteSaison ; choisirRemise garde la plus forte (egalite -> duree) ; acompte arrondi au millier superieur : correct. Petit point : montantRemise est private alors que le TODO la citait comme methode publique | - |
| 3 | `dd3d638` | BEGIN IMMEDIATE + re-verification de la dispo dans la transaction + ROLLBACK en cas d'erreur : correct. Remarque : ligne 31 de Reservation.php `$bungalow = $resultat['detail'] ? $demande : null;` est du code mort, ecrase juste apres -> a supprimer. concurrence.php demontre bien (a) et (b) | - |

## Étiquettes de fin de niveau posées par moi
# Notes du binome

**Binome :** TOLOTRY Ny Avo Sedra Niaina (A) et RAKOTONIAINA Harison Mahery(B)
**Groupe / classe :P18 A**

## Repartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilite (R2) |
| 2 | Saisons, week-end, sejour minimal (R5 a R7) | Remises, taxe, acompte (R8 a R12) |
| 3 | Annulation (R13, R14) | Reservation sure (R15) et verification de R9 (sejours termines) |

## Architecture choisie

Nous avons choisi une architecture **MVC simple**, sans framework supplementaire
en plus de Flight PHP.

- **Vue** : `app/views/accueil.php` (fournie). Elle affiche seulement les variables
  que la route lui transmet (`resultat`, `message`, `saisie`).
- **Controleur** : les routes de `public/index.php` (`POST /devis`, `POST /reserver`,
  `POST /annuler/@id`). Il n'y a pas de classe controleur separee : chaque route reste
  courte, elle lit la demande, appelle le modele, puis transmet le resultat a la vue.
- **Modele** : les classes de `src/`, espace de noms `Bungalows`. Toutes les regles de
  gestion (R1 a R15) et les requetes SQL y sont. Le modele ne connait ni HTML ni Flight.

Pourquoi ce choix :
1. Les regles ne sont pas dans les routes, donc on peut les verifier avec des jeux
   d'essai sans ouvrir le navigateur.
2. La date du jour est un parametre des methodes (jamais lue dans une regle), ce qui
   rend les verifications reproductibles.
3. `POST /devis` et `POST /reserver` partagent la meme chaine de controles grace a la
   classe `Sejour`, sans code duplique.
4. Chacun travaille sur ses propres fichiers, donc peu de conflits Git.

| Classe | Role | Niveau | Auteur |
|---|---|---|---|
| `Bungalows\Base` | Connexion SQLite (fournie) | - | fournie |
| `Bungalows\Dates` | Outils de dates : lire, ecart en jours, ajouter, liste des nuits (fournie) | - | fournie |
| `Bungalows\Validation` | Controle de la demande : dates valides, arrivee pas dans le passe, depart apres l'arrivee, 30 nuits maximum, au moins un adulte, capacite (R1, R3, R4) | 1 | A |
| `Bungalows\Disponibilite` | Chevauchement avec les reservations CONFIRMEE et les fermetures, en une requete SQL a parametres lies, avec possibilite d'ignorer une reservation (R2) | 1 | B |
| `Bungalows\Saisons` | Saison de chaque nuit, prix d'une nuit avec majoration week-end, sejour minimal (R5, R6, R7) | 2 | A |
| `Bungalows\Devis` | Sous-total, remise de duree, remise de fidelite (comptage des sejours termines), non-cumul, net, taxe, acompte (R8 a R12, R9) | 2 | B |
| `Bungalows\Sejour` | Enchaine Validation, Disponibilite, sejour minimal et Devis, et retourne `erreurs`, `lignes`, `detail`, `reservable` ; utilisee par `/devis` et `/reserver` | 2 | A + B |
| `Bungalows\Annulation` | Palier de penalite, seuils doubles si la nuit d'arrivee est de haute saison, remboursement, reste du, annulation logique (R13, R14) | 3 | A |
| `Bungalows\Reservation` | Enregistrement dans une transaction BEGIN IMMEDIATE avec COMMIT ou ROLLBACK dans tous les cas (R15) | 3 | B |

Fichiers hors `src/` : `concurrence.php` (preuve de la double reservation, niveau 3)
Conventions communes : dates en texte `AAAA-MM-JJ` ; montants en entiers (ariary), sans
`float` ; nuit designee par la date du soir ; date du jour passee en parametre.

## Chevauchement de deux sejours (a faire a la main)

| Periode 1 | Periode 2 | Chevauchement ? |
|---|---|---|
| 10 -> 14 janvier | 14 -> 16 janvier | Non |
| 10 -> 14 janvier | 13 -> 15 janvier | Oui |
| 10 -> 20 janvier | 12 -> 13 janvier | Oui |
| 10 -> 12 janvier | 10 -> 12 janvier | Oui |

## Cas limites reperes (au moins 5)

| N | Exigence | Cas limite | Decision prise | Comment verifie |
|---|---|---|---|---|
| 1 | R7 | Nuit du 24 decembre et nuit du 1er janvier | `estPeriodeNoel` compare seulement MM-JJ (`>= '12-24'` ou `<= '01-01'`), donc la periode a cheval sur le nouvel an est couverte sans cas special | Tests php : 26 dec -> 2 jan donne min = 5 |
| 2 | R5 | Nuit du 15 juillet (borne haute saison) | La borne est **incluse** : `'07-15' <= md <= '09-15'` ; le 14 juillet reste en moyenne | Test php : coefficient(2027-07-15) = 150, coefficient(2027-07-14) = 120 |
| 3 | R4 | Sejour de exactement 30 nuits | `ecartJours > 30` refuse, donc 30 nuits pile est accepte | Test php : 10 fev -> 11 mars 2027 (30 nuits) accepte, 12 mars (31) refuse |
| 4 | R13 | Annulation le jour de l'arrivee, ou apres l'arrivee mais avant le depart | Les deux donnent 100 % de penalite : '0 ou 1 jour, ou arrivee depassee' | Table de decision ; a verifier au niveau 3 avec des essais curl |
| 5 | R2 | Arrivee le jour du depart d'un autre sejour | Pas de chevauchement : le jour de depart n'est pas une nuit. La condition utilise `<` et `>` stricts, jamais `<=` | Essais du niveau 1 : Ylang 16 -> 18 janvier accepte malgre le sejour de Rasoa qui finit le 16 |

## Table de decision de l'annulation

| Jours avant l'arrivee | Hors haute saison | Haute saison |
|---|---|---|
| 14 ou plus (28 ou plus) | 0 % | 0 % |
| 7 a 13 (14 a 27) | 30 % | 30 % |
| 2 a 6 (4 a 13) | 70 % | 70 % |
| 0 ou 1 (0 a 3), ou arrivee depassee | 100 % | 100 % |

Regle : `jours = ecartJours(jourAnnulation, arrivee)` ; si la nuit d'arrivee est de haute saison (coefficient 150), les seuils sont doubles.

## Reponses aux questions

1. Deux sejours se chevauchent quand ils ont au moins une nuit en commun. La condition est : `arrivee_A < depart_B ET depart_A > arrivee_B`. Elle marche pour les 4 cas du tableau : par exemple 10->14 et 14->16 donne `depart_A > arrivee_B` soit `14 > 14` = faux, donc pas de chevauchement. Les comparaisons sont strictes (`<` et `>`, jamais `<=`) parce que le jour du depart n'est pas une nuit : un client qui part le 14 et un autre qui arrive le 14 ne dorment jamais en meme temps dans le bungalow.

2. On accepte une arrivee le jour d'un depart parce que le jour du depart n'est pas une nuit : le premier client part le matin du 14, le second arrive le soir du 14 pour dormir. Exemple de la vie reelle : a l'hotel, une chambre liberee a 11h le jour J peut etre louee pour la nuit du J.

3. 'Non applicable' (R9) veut dire que la remise de fidelite n'existe meme pas : des qu'une nuit est de haute saison, on ne la calcule pas du tout. 'Non cumulable' (R10) veut dire qu'elle est calculee mais on ne l'applique pas parce qu'une autre remise plus forte existe deja : on garde la plus forte. En resume : R9 decide si la remise a le droit d'exister, R10 decide laquelle on garde.

4. La taxe est de 2000 Ar par adulte et par nuit, mais seulement sur les 7 premieres nuits. Pour 14 nuits on compte `min(14, 7) = 7` nuits : 2 adultes x 7 nuits x 2000 Ar = 28 000 Ar. Les nuits au-dela de 7 ne sont pas taxees.

5. Le 14 juillet est encore en saison moyenne, donc les seuils sont les seuils normaux : a 13 jours avant l'arrivee on est dans le palier 7 a 13 jours = 30 %. Le 15 juillet est la premiere nuit de haute saison : les seuils sont doubles, donc 13 jours tombe dans le palier 4 a 13 jours = 70 %. C'est normal que les penalites soient differentes : seule la nuit d'arrivee compte pour savoir si on applique les seuils doubles, et elle change de saison d'un jour a l'autre.

6. Un `DELETE` efface la ligne, donc on perd deux informations : le **statut ANNULEE** (on ne sait plus que la reservation a ete annulee, elle disparait de l'historique) et les **montants de l'annulation** (penalite, remboursement, date d'annulation). La gerante ne pourrait plus prouver ce qui s'est passe ni verifier ce que le client doit encore.

7. Sans verrou, la sequence est : A verifie la dispo (libre), B verifie la dispo (libre aussi, car A n'a pas encore insere), A insere, B insere -> double reservation. Avec `BEGIN IMMEDIATE`, A verrouille la base tout de suite : quand B essaie de commencer sa transaction il est bloque ('database is locked'). Quand A fait COMMIT, B retente : la reservation de A est maintenant CONFIRMEE, donc la disponibilite refuse B. Le verrou empeche les deux clients de passer la verification en meme temps.



## Bogue le plus instructif

Symptome : une annulation faite exactement 14 jours avant l'arrivee affichait une penalite de 30 % au lieu de 0 %.
Cause : dans `pourcentage()` j'avais ecrit `$joursAvant > SEUIL_GRATUIT` au lieu de `>=` ; a exactement 14 jours, le palier gratuit ne s'appliquait pas.
Correction : remis `>=`, car le seuil du sujet est « 14 jours ou plus » (borne incluse).
Lecon : tout ce projet tourne autour des bornes (`<` vs `<=`, nuit incluse ou non) ; des que je touche un seuil, je teste la valeur exacte.

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `59c0a8c` |
| 2 | `niveau-2` | `57ca857` |
| 3 | `niveau-3` | `922b4bb` |
