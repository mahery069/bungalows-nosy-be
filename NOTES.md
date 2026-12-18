# Notes du binôme

**Binôme :** TOLOTRY Ny Avo Sedra Niaina (A) et RAKOTONIAINA Harison Mahery(B)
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

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R7 | Nuit du 24 decembre et nuit du 1er janvier | `estPeriodeNoel` compare seulement MM-JJ (`>= '12-24'` ou `<= '01-01'`), donc la periode a cheval sur le nouvel an est couverte sans cas special | Tests php : 26 dec -> 2 jan donne min = 5 |
| 2 | R5 | Nuit du 15 juillet (borne haute saison) | La borne est **incluse** : `'07-15' <= md <= '09-15'` ; le 14 juillet reste en moyenne | Test php : coefficient(2027-07-15) = 150, coefficient(2027-07-14) = 120 |
| 3 | R4 | Sejour de exactement 30 nuits | `ecartJours > 30` refuse, donc 30 nuits pile est accepte | Test php : 10 fev -> 11 mars 2027 (30 nuits) accepte, 12 mars (31) refuse |
| 4 | R13 | Annulation le jour de l'arrivee, ou apres l'arrivee mais avant le depart | Les deux donnent 100 % de penalite : « 0 ou 1 jour, ou arrivee depassee » | Table de decision ; a verifier au niveau 3 avec des essais curl |
| 5 | R2 | Arrivee le jour du depart d'un autre sejour | Pas de chevauchement : le jour de depart n'est pas une nuit. La condition utilise `<` et `>` stricts, jamais `<=` | Essais du niveau 1 : Ylang 16 -> 18 janvier accepte malgre le sejour de Rasoa qui finit le 16 |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 ou plus (28 ou plus) | 0 % | 0 % |
| 7 a 13 (14 a 27) | 30 % | 30 % |
| 2 a 6 (4 a 13) | 70 % | 70 % |
| 0 ou 1 (0 a 3), ou arrivee depassee | 100 % | 100 % |

Regle : `jours = ecartJours(jourAnnulation, arrivee)` ; si la nuit d'arrivee est de haute saison (coefficient 150), les seuils sont doubles.

## Réponses aux questions

1. Le chevauchement se teste par : `arrivee_A < depart_B ET depart_A > arrivee_B`. Deux comparaisons strictes suffisent : le premier sejour commence avant la fin du second, et finit apres le debut du second. Une seule nuit commune existe dans ce cas. Les bornes sont strictes car le jour du depart n'est pas une nuit : un depart le jour J et une arrivee le jour J ne se chevauchent pas (10 -> 14 vs 14 -> 16 : `14 > 14` est faux, donc pas de conflit).
2. 
5. Une arrivee le 14 juillet est en saison **moyenne** (le 15 juillet commence la haute saison) : a 13 jours avant, le palier est 30 %. Une arrivee le 15 juillet est en **haute saison** : les seuils sont doubles, donc 13 jours tombe dans le palier « 4 a 13 jours » a 70 %. Le pourcentage change parce que seule la nuit d'arrivee compte pour savoir si on applique les seuils doubles.
6. Un `DELETE` detruirait deux informations : le **statut ANNULEE** (l'historique du sejour, qui ne doit plus bloquer mais rester visible) et les montants de l'annulation (**penalite**, **remboursement**, **date d'annulation**). La gerante ne pourrait plus prouver ce qui s'est passe ni justifier les sommes remises.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
