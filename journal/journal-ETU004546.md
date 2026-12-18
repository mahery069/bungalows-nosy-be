# Journal de bord individuel

**Nom et prénom :** RAKOTONIAINA Harison Mahery
**Numéro étudiant :** ETU004546
**Binôme avec :** TOLOTRY Ny Avo Sedra Niaina (ETU004141)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 12h30 | 1 | Requête SQL de disponibilité (R2) : réservations CONFIRMEE + fermetures, paramètre ignorerId | `e30d75e` | 7 cas : 4 refus, 3 acceptés | UNION ALL, bornes exclusives départ, statut CONFIRMEE seulement |
| 2 | 18/12 13h39 | 2 | Remise durée (R8) : seuils 7/14 nuits, constantes, Saisons::detailNuits stub | `2e98cda` | B (7 nuits 10 % = 133 200), F (14 nuits 15 % = 555 000) | Stub Saisons pour développer en parallèle |
| 3 | 18/12 13h49 | 2 | Remise fidélité (R9) : compterSejoursTermines, pourcentageFidelite, email normalisé, non applicable haute saison | `17e0b16` | C, D, D2, E | Faly 5 séjours, Rakoto 2, majuscules gérées |
| 4 | 18/12 13h56 | 2 | Non-cumul remises (R10) : choisirRemise, plus forte, égalité -> durée | `202c072` | C, D, D2, E, égalité | Type et pourcentage retournés |
| 5 | 18/12 14h10 | 2 | Taxe de séjour (R11) : 2000 Ar/adulte/nuit, max 7 nuits, enfants exonérés | `73d176d` | A (12 000), B (28 000), D (30 000), F (28 000), H (24 000) | Constantes, min(nbNuits, 7) |
| 6 | 18/12 14h15 | 2 | Acompte (R12) : 30% net arrondi millier supérieur, max net, net entier si < 7 jours | `42aca58` | A (184 000), B (360 000), D (259 000), D2 (267 000), E (405 000), F (944 000), G (net entier), H (519 000) | Cas limites: net petit, 7 jours exact, 6 jours |
| 7 | 18/12 14h28 | 2 | Intégration Sejour::evaluer : Validation + Disponibilite + Sejour minimal + Devis | `6a8819a` | 6 tests : valide, capacité, date invalide, passé, occupé, séjour min | Stub Validation pour test autonome |
| 8 | 18/12 15h00 | 2 | Correction affichage Sejour : nbNuits et pourcentages en string, vraie Saisons (A) branchée | `7e20c99` | Vanille 18->31 déc 2026 (13 nuits haute) : sous-total 3 726 000, remise 10%, acompte net entier | "13 Ar" corrigé en "13", prix haute saison 324 000/270 000 OK |
| 9 | 18/12 15h21 | 3 | Réservation (R15) : transaction BEGIN IMMEDIATE, route POST /reserver, re-vérifications, ROLLBACK | `aaf3cf1` | Vanille 1->15 fév 2027 OK, double résa bloquée | BEGIN IMMEDIATE, COMMIT/ROLLBACK try/catch/finally |
| 10 | 18/12 15h30 | 3 | Concurrence (R15) : concurrence.php double résa sans verrou vs BEGIN IMMEDIATE, PRAGMA busy_timeout | `dd3d638` | (a) double résa obtenue, (b) refusée | Race condition check-then-insert démontrée |
| 11 | 18/12 16h15 | Bonus | Bonus A : prochaine arrivée libre — Disponibilite::prochaineArriveeLibre (horizon 1 an, réutilise estLibre) + route POST /prochaine-arrivee | `41807d5` | Bungalow 1/3 nuits→2026-12-31, Bungalow 2/5 nuits→2027-03-08 (fermeture), Bungalow 1/10 nuits→2027-06-25 | Ajout méthode statique + route, tests OK |
| 12 | 18/12 16h20 | Bonus | Bonus B : trigger SQLite anti-chevauchement — bonus-declencheur.sql (BEFORE INSERT/UPDATE, message CHEVAUCHEMENT) | `41807d5` | Test 1 (OK), Test 2 (CHEVAUCHEMENT), Test 3 (OK) | Réponse question bonus : NON, trigger + BEGIN IMMEDIATE = complémentaires (défense en profondeur) |

## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 |niveau-1| |
| 2 | niveau-2| |
| 3 |niveau-3| |