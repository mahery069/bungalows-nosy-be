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

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `59c0a8c` |
| 2 | `niveau-2` | `57ca857` |
| 3 | `niveau-3` | `922b4bb` |
