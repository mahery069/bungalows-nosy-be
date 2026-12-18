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

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | | | | |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. 
2. 

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
