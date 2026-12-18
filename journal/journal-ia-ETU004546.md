# Journal d'usage de l'IA individuel

**Nom et prénom :** RAKOTONIAINA Harison Mahery
**Numéro étudiant :** ETU004546
**Binôme avec :** TOLOTRY Ny Avo Sedra Niaina (ETU004141)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|---|
| 1 | 12h30 | Claude (Fable 5.2) | Aide pour écrire la requête SQL unique R2 : UNION ALL réservations CONFIRMEE + fermetures, bornes exclusives, paramètre ignorerId | Modifiée | Requête écrite à la main, inversion bornes `<`/`<=` après test cas limites, ajout commentaires | 7 cas testés : 4 refus (chevauchement), 3 acceptés | `e30d75e` |
| 2 | 13h56 | Claude (Fable 5.2) | Aide pour la logique non-cumul R10 : choisirRemise() compare durée vs fidélité, égalité → durée, cas "non applicable" haute saison | Modifiée | Logique codée à la main, clarification "non applicable" vs "non cumulable", tests égalité 10%/10% | Cas C, D, D2, E, égalité : tous conformes | `202c072` |
| 3 | 14h15 | ChatGPT | Aide pour la formule acompte R12 : 30% net arrondi millier supérieur, max net, net entier si < 7 jours | Modifiée | Formule corrigée `intdiv(net*30+99999,100000)*1000`, tests cas limites net < 1000 | A..H + cas limites (net 500, 999, 7j exact) OK | `42aca58` |
| 4 | 15h21 | Claude (Fable 5.2) | Aide pour Reservation::enregistrer : BEGIN IMMEDIATE, re-vérification dispo dans transaction, ROLLBACK try/catch/finally | Modifiée | Code écrit à la main, ajout re-check Disponibilite après BEGIN IMMEDIATE, distinction erreurs | Double résa bloquée, résa valide OK | `aaf3cf1` |
| 5 | 15h30 | Claude (Fable 5.2) | Aide pour concurrence.php : démontrer race condition, 2 connexions SQLite, BEGIN IMMEDIATE + busy_timeout | Gardée | Simulation check-then-insert codée à la main, PRAGMA busy_timeout=5000 | (a) 2 réservations créées, (b) 2e refusée SQLITE_BUSY | `dd3d638` |
| 6 | 16h15 | Claude (Fable 5.2) | Aide pour Bonus A : Disponibilite::prochaineArriveeLibre (boucle 365j, réutilise estLibre), route POST /prochaine-arrivee | Gardée | Méthode et route codées à la main, import Disponibilite ajouté, tests 3 cas | 3 tests : 2026-12-31, 2027-03-08, 2027-06-25 | `41807d5` |

## Bilan personnel (trois à cinq lignes)

1. La requête SQL R2 avec bornes exclusives (`arrivee < depart_B AND depart > arrivee_B`) et `UNION ALL` réservations/fermetures était contre-intuitive ; l'IA a aidé à valider les 7 cas de chevauchement.
2. La distinction R9 "non applicable" (haute saison = 0%) vs R10 "non cumulable" (choix max, égalité → durée) a nécessité plusieurs itérations pour être claire.
3. La formule acompte `intdiv(net*30+99999,100000)*1000` (plafond au millier) et le cas "net entier si < 7 jours" étaient sources d'erreurs sur les petits montants.
4. Le pattern `BEGIN IMMEDIATE` + re-vérification dans la transaction + `ROLLBACK` dans `finally` pour R15 est une construction critique pour la concurrence que l'IA a aidé à structurer.
5. La démonstration de concurrence avec deux connexions SQLite indépendantes et `PRAGMA busy_timeout` m'a prouvé que le verrou applicatif ne suffit pas sans verrou BD.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.