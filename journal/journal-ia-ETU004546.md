# Journal d'usage de l'IA individuel

**Nom et prénom :** RAKOTONIAINA Harison Mahery
**Numéro étudiant :** ETU004546
**Binôme avec :** TOLOTRY Ny Avo Sedra Niaina (ETU004141)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.
## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 12h30 | Claude  | Requête SQL unique R2 : UNION ALL réservations CONFIRMEE + fermetures, bornes exclusives (< au lieu de <=), paramètre ignorerId pour modification | Gardée | Ajout commentaires, inversion bornes `<`/`<=` après test cas limites | 7 cas : 4 refus (chevauchement), 3 acceptés | `e30d75e` |
| 2 | 13h56 | Claude  | Logique non-cumul R10 : choisirRemise() qui compare remise durée vs fidélité, règle égalité → durée, cas "non applicable" fidélité (haute saison) | Modifiée | Clarification différence "non applicable" (R9) vs "non cumulable" (R10), tests égalité 10%/10% | Cas C, D, D2, E, égalité : tous conformes | `202c072` |
| 3 | 14h15 | Chatgpt  | Formule acompte R12 : 30% du net arrondi au millier supérieur (plafond), max net, net entier si séjour < 7 jours | Modifiée | Correction formule `intdiv(net*30+99999,100000)*1000`, tests cas limites net < 1000 | A..H + cas limites (net 500, 999, 7j exact) OK | `42aca58` |
| 4 | 15h21 | Claude  | Reservation::enregistrer avec BEGIN IMMEDIATE : re-vérification dispo DANS la transaction, ROLLBACK try/catch/finally, gestion erreurs PDO | Modifiée | Ajout re-check Disponibilite::estLibre après BEGIN IMMEDIATE, distinction erreur dispo vs erreur BD | Double résa bloquée, résa valide OK | `aaf3cf1` |
| 5 | 15h30 | Claude  | concurrence.php : démontrer race condition réelle, 2 connexions SQLite, sans verrou → double résa, avec BEGIN IMMEDIATE + busy_timeout → 2e bloquée | Gardée | Simulation check-then-insert sans re-vérification (pattern réel), PRAGMA busy_timeout=5000 | (a) 2 réservations créées, (b) 2e refusée SQLITE_BUSY | |
| 6 | 16h15 | Claude  | Bonus A : Disponibilite::prochaineArriveeLibre — boucle sur 365 jours, réutilise estLibre, route POST /prochaine-arrivee | Gardée | Ajout import Disponibilite dans index.php, test 3 cas (libre, fermé, occupé) | 3 tests : 2026-12-31, 2027-03-08, 2027-06-25 | `41807d5` |
| 7 | 16h20 | Claude  | Bonus B : trigger SQLite BEFORE INSERT/UPDATE anti-chevauchement, message CHEVAUCHEMENT, démo 2 INSERT + réponse question bonus | Gardée | Création bonus-declencheur.sql complet (2 triggers INSERT/UPDATE, démo, explication complète) | Test 1/3 OK, Test 2 CHEVAUCHEMENT, réponse : NON (complémentaires) | `41807d5` |

## Bilan personnel (trois à cinq lignes)

1. La requête SQL R2 avec bornes exclusives (`arrivee < depart_B AND depart > arrivee_B`) et `UNION ALL` réservations/fermetures était contre-intuitive ; l'IA a aidé à valider les 7 cas de chevauchement.
2. La distinction R9 "non applicable" (haute saison = 0%) vs R10 "non cumulable" (choix max, égalité → durée) a nécessité plusieurs itérations pour être claire.
3. La formule acompte `intdiv(net*30+99999,100000)*1000` (plafond au millier) et le cas "net entier si < 7 jours" étaient sources d'erreurs sur les petits montants.
4. Le pattern `BEGIN IMMEDIATE` + re-vérification dans la transaction + `ROLLBACK` dans `finally` pour R15 est une construction critique pour la concurrence que l'IA a structurée.
5. La démonstration de concurrence avec deux connexions SQLite indépendantes et `PRAGMA busy_timeout` m'a prouvé que le verrou applicatif ne suffit pas sans verrou BD.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.