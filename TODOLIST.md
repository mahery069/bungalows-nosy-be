# TODO personne A : TP Bungalows de Nosy Be

Date du jour de reference pour les essais : **2026-12-18** (sauf indication).
Regles generales : montants en **entiers** (aucun `float`), date du jour en **parametre** (jamais de `date()` dans une regle), requetes SQL avec **parametres lies**.
Le code est ecrit par nous, l'IA est declaree dans `journal/journal-ia-ETU<numero>.md`, et chacun doit pouvoir expliquer son code en seance.

Mes classes : `Validation`, `Saisons`, `Annulation`, et `Sejour` (avec B).

---

# 0. Avant de coder (a faire a deux)

- [ ] Creer le depot **public** (GitHub ou GitLab), vide, sans fichier d'initialisation, et ajouter B avec droit d'ecriture
- [ ] Dans le dossier du projet : `git init`, `git add .`, premier commit `Projet de depart`, `git remote add origin <adresse>`, `git push -u origin main`
- [ ] B fait `git clone` et travaille avec **son propre compte**
- [ ] Verifier que le depot s'ouvre en navigation privee
- [ ] `composer install`, puis `php -S localhost:8000 -t public` : la page d'accueil doit s'afficher
- [ ] Copier les modeles :
  - `journal/modele-journal.md` vers `journal/journal-ETU<mon numero>.md`
  - `journal/modele-journal-ia.md` vers `journal/journal-ia-ETU<mon numero>.md`
- [ ] Mettre l'architecture choisie dans `NOTES.md`
- [ ] Remplir le haut de `NOTES.md` : noms du binome, groupe, tableau de repartition
- [ ] Convenir avec B des noms de methodes (voir ci-dessous)

## Noms de methodes a convenir avec B

- [ ] `Validation::verifier(array $demande, ?array $bungalow, string $jour): array` retourne la liste des textes de refus
- [ ] `Saisons::coefficient(string $nuit): int` retourne 100, 120 ou 150
- [ ] `Saisons::estHaute(string $nuit): bool`
- [ ] `Saisons::prixNuit(int $prixBase, string $nuit): int`
- [ ] `Saisons::detailNuits(int $prixBase, string $arrivee, string $depart): array` retourne la liste `[nuit, prix]`
- [ ] `Saisons::contientHauteSaison(string $arrivee, string $depart): bool` (pour R9, utilise par B)
- [ ] `Saisons::sejourMinimal(string $arrivee, string $depart): int` retourne 1, 3 ou 5
- [ ] `Sejour::evaluer(PDO $db, array $demande, string $jour): array` retourne `erreurs`, `lignes`, `detail`, `reservable`

---

# Niveau 1 : validation de la demande (R1, R3, R4)

Travail de B en parallele : disponibilite (R2).

## A faire a la main avant de coder

- [ ] Remplir avec B le tableau des 4 chevauchements dans `NOTES.md`
- [ ] Dessiner les deux segments sur papier
- [ ] Repondre a la **question 1** dans `NOTES.md` : la condition unique a deux comparaisons

## R1 : dates

- [ ] Les deux dates sont de vraies dates `AAAA-MM-JJ` (utiliser `Dates::lire`)
- [ ] `2027-02-30` et `2027-2-5` sont refusees
- [ ] L'arrivee n'est pas dans le passe (arriver le jour meme est permis)
- [ ] Le depart est strictement apres l'arrivee
- [ ] Si une date est invalide, **seul** ce refus s'affiche

## R4 : duree et adulte

- [ ] 30 nuits au maximum
- [ ] Au moins 1 adulte

## R3 : capacite

- [ ] `adultes + ceil(enfants / 2) <= capacite` du bungalow
- [ ] Calcul en entiers : `adultes + intdiv(enfants + 1, 2)`
- [ ] Un numero de bungalow inexistant est refuse

## Affichage des refus

- [ ] Date invalide : seul ce refus s'affiche
- [ ] Sinon, les refus de duree, d'adulte et de capacite s'affichent **ensemble**
- [ ] Chaque refus est un texte clair

## Route et squelette de `Sejour`

- [ ] Creer `Sejour::evaluer()` avec seulement Validation et Disponibilite (B ajoute le reste au niveau 2)
- [ ] Route `POST /devis` courte : lit la demande, appelle `Sejour::evaluer`, affiche les refus ou le message « demande acceptable »
- [ ] Passer `saisie` a `page()`

## Jeux d'essai (date du jour 2026-12-18)

| Bungalow | Sejour | Adultes / enfants | Resultat attendu |
|---|---|---|---|
| Ylang | 10 -> 13 fevrier 2027 | 2 / 1 | Refus : capacite |
| Vanille | 10 -> 13 fevrier 2027 | 2 / 4 | Accepte |
| Vanille | 10 -> 13 fevrier 2027 | 2 / 5 | Refus : capacite |
| Vanille | 10 -> 13 fevrier 2027 | 0 / 1 | Refus : au moins un adulte |
| Vanille | 30 fevrier 2027 -> 4 mars 2027 | 2 / 0 | Refus : date invalide (tester avec `curl`) |
| Vanille | 10 -> 10 fevrier 2027 | 2 / 0 | Refus : depart pas apres l'arrivee |
| Vanille | 10 fevrier -> 13 mars 2027 | 2 / 0 | Refus : plus de 30 nuits |
| Ylang | 10 -> 12 decembre 2026 | 2 / 0 | Refus : arrivee dans le passe |

- [ ] Verifier aussi les 7 essais de disponibilite de B via la route

## Fin du niveau 1

- [ ] Un commit par tache, message court en francais
- [ ] Noter chaque commit dans mon journal (date, heure, niveau, tache, hash 7 caracteres, jeu d'essai)
- [ ] Relire le code de B : une remarque dans « Relectures croisees », et la suite donnee
- [ ] `git tag niveau-1`, puis `git push --tags`

---

# Niveau 2 : saisons, week-end, sejour minimal (R5, R6, R7)

Travail de B en parallele : remises, taxe, acompte (R8 a R12). B a besoin de mon `prixNuit` : le livrer en premier.

## R5 : saison de chaque nuit (bornes incluses)

- [ ] Haute (150) : du 15 juillet au 15 septembre, et du 15 decembre au 5 janvier
- [ ] Moyenne (120) : du 1er mai au 14 juillet, et du 16 septembre au 30 novembre
- [ ] Basse (100) : le reste (6 janvier au 30 avril, 1er au 14 decembre)
- [ ] Decider sur le mois et le jour (pas sur l'annee) ; la haute saison de fin d'annee s'ecrit avec un « ou »
- [ ] `Saisons::coefficient` et `Saisons::estHaute`

## R6 : prix d'une nuit

- [ ] Vendredi et samedi majores de 20 %, multiplie avec la saison
- [ ] `prix = base x saison% x weekend% / 10 000`, en entiers
- [ ] Arrondi a l'ariary le plus proche : `intdiv($base * $saison * $weekend + 5000, 10000)`
- [ ] `Saisons::prixNuit` et `Saisons::detailNuits`
- [ ] Verifier (Vanille, 180 000 Ar) :
  - [ ] jeudi 4 fevrier 2027 : 180 000
  - [ ] vendredi 5 fevrier 2027 : 216 000
  - [ ] vendredi 16 juillet 2027 : 324 000

## R7 : sejour minimal

- [ ] 5 nuits si au moins une nuit tombe entre le 24 decembre et le 1er janvier (inclus)
- [ ] Sinon 3 nuits si au moins une nuit est de haute saison
- [ ] Sinon 1 nuit ; l'exigence la plus forte s'applique
- [ ] `Saisons::sejourMinimal` et `Saisons::contientHauteSaison`
- [ ] Controle seulement si la demande est valide (apres le niveau 1)
- [ ] Verifier :
  - [ ] 24 -> 27 decembre 2027 : refus (5 nuits minimum)
  - [ ] 14 -> 16 juillet 2027 : refus (3 nuits minimum, la nuit du 15 est de haute saison)
  - [ ] 20 -> 23 decembre 2027 : accepte

## Integration

- [ ] Completer `Sejour::evaluer` avec B : controle du sejour minimal, puis appel de `Devis`
- [ ] Les refus R7 et R2 peuvent s'afficher ensemble
- [ ] Verifier les sous-totaux : A (612 000), B (1 332 000), E (1 350 000), F (3 700 000), H (1 728 000)

## Fin du niveau 2

- [ ] Commits, journal, relecture croisee du code de B
- [ ] `git tag niveau-2`, puis `git push --tags`

---

# Niveau 3 : annulation (R13, R14)

Travail de B en parallele : reservation sure (R15) et `concurrence.php`.

## Avant de coder

- [ ] Construire la **table de decision** dans `NOTES.md`, une ligne par palier, pour les deux saisons :

| Jours avant l'arrivee | Hors haute saison | Haute saison |
|---|---|---|
| 14 ou plus (28 ou plus) | 0 % | 0 % |
| 7 a 13 (14 a 27) | 30 % | 30 % |
| 2 a 6 (4 a 13) | 70 % | 70 % |
| 0 ou 1 (0 a 3), ou arrivee depassee | 100 % | 100 % |

## R14 : seuils doubles en haute saison

- [ ] Reutiliser `Saisons::coefficient` sur la **nuit d'arrivee** uniquement (150 = haute saison)
- [ ] Le reste du sejour ne compte pas

## R13 : penalite

- [ ] `jours = Dates::ecartJours(jourAnnulation, arrivee)`
- [ ] `Annulation::pourcentage(string $arrivee, string $jourAnnulation): int`
- [ ] Penalite = pourcentage du **net**, arrondie a l'ariary le plus proche : `intdiv($net * $pct + 50, 100)`
- [ ] `remboursement = max(0, verse - penalite)`
- [ ] `reste du = max(0, penalite - verse)`

## Annulation logique et route

- [ ] `Annulation::annuler(PDO $db, int $id, string $jour): array`
- [ ] Statut `ANNULEE`, avec `penalite`, `remboursement` et `annulee_le` enregistres
- [ ] **Jamais de `DELETE`**
- [ ] Refus : reservation inconnue, reservation deja annulee, date d'annulation egale ou posterieure au depart (sejour termine)
- [ ] Route `POST /annuler/@id` courte, la regle est dans `src/`
- [ ] Afficher le resultat via `message` (`ok` ou `erreur`), avec penalite, remboursement et reste du

## Jeux d'essai (repartir d'une base neuve : supprimer `data/bungalows.sqlite`)

| Reservation | Date d'annulation | Jours avant | Penalite | Remboursement | Reste du |
|---|---|---|---|---|---|
| Rakoto (Ylang, 10 -> 14 janvier 2027, net 456 000, verse 137 000) | 27 decembre 2026 | 14 | 0 | 137 000 | 0 |
| idem | 3 janvier 2027 | 7 | 136 800 | 200 | 0 |
| idem | 5 janvier 2027 | 5 | 319 200 | 0 | 182 200 |

Haute saison : creer d'abord une reservation Vanille du 10 au 15 aout 2027 (client inconnu, net 1 458 000, acompte verse 438 000).

| Date d'annulation | Jours avant | Penalite | Remboursement | Reste du |
|---|---|---|---|---|
| 13 juillet 2027 | 28 | 0 | 438 000 | 0 |
| 28 juillet 2027 | 13 | 1 020 600 | 0 | 582 600 |
| 6 aout 2027 | 4 | 1 020 600 | 0 | 582 600 |
| 7 aout 2027 | 3 | 1 458 000 | 0 | 1 020 000 |

- [ ] Annuler une reservation deja annulee : refus
- [ ] Annuler a la date du depart ou apres : refus
- [ ] Apres annulation, recreer la **meme** reservation : accepte (avec B)

## Questions

- [ ] **Question 5** : pourquoi 14 juillet (30 %) et 15 juillet (70 %) donnent des penalites differentes, 13 jours avant
- [ ] **Question 6** : pourquoi un `DELETE` serait une erreur, deux informations perdues

## Fin du niveau 3

- [ ] Commits, journal, relecture croisee du code de B
- [ ] `git tag niveau-3`, puis `git push --tags`

---

# Livraison (ma part)

- [ ] Reponses aux questions 1, 5 et 6 dans `NOTES.md`
- [ ] Ma part des **5 cas limites** (exigence, cas, decision, comment verifie), par exemple : nuit du 24 decembre et du 1er janvier (R7), nuit du 15 juillet (R5), annulation le jour de l'arrivee (R13), annulation apres l'arrivee mais avant le depart (R13), 30 nuits exactement (R4)
- [ ] Mon **bogue le plus instructif** (5 lignes : symptome, cause, correction), note au fil du travail
- [ ] Mon journal de bord : toutes les lignes avec hash, relectures croisees, etiquettes des 3 niveaux
- [ ] Mon journal IA : une ligne par echange important, bilan de 3 a 5 lignes, declaration cochee
- [ ] Captures d'ecran : un refus, un devis, une annulation
- [ ] Dernier `git push` **avant la cloture** : seuls les commits pousses comptent
- [ ] Aucun mot de passe ni donnee personnelle reelle dans le depot

---

# Rythme de travail

1. Coder une tache (une regle ou un jeu d'essai)
2. Verifier avec le jeu d'essai du sujet
3. `git add`, puis `git commit -m "Ajout du controle de capacite"`
4. `git log --oneline` : recopier les 7 premiers caracteres du hash
5. Noter la ligne dans le journal de bord
6. Si l'IA a aide : une ligne dans le journal IA
7. `git push` apres chaque commit (le journal part dans le commit suivant)
# TODO personne B : TP Bungalows de Nosy Be

Date du jour de reference pour les essais : **2026-12-18** (sauf indication).
Regles generales : montants en **entiers** (aucun `float`), date du jour en **parametre** (jamais de `date()` dans une regle), requetes SQL avec **parametres lies**.
Le code est ecrit par nous, l'IA est declaree dans `journal/journal-ia-ETU<numero>.md`, et chacun doit pouvoir expliquer son code en seance.

Mes classes : `Disponibilite`, `Devis`, `Reservation`, et `Sejour` (avec A).

---

# 0. Avant de coder

- [ ] Accepter l'invitation au depot, `git clone`, travailler avec **mon propre compte**
- [ ] Verifier que le depot s'ouvre en navigation privee
- [ ] `composer install`, puis `php -S localhost:8000 -t public`
- [ ] Copier les modeles :
  - `journal/modele-journal.md` vers `journal/journal-ETU<mon numero>.md`
  - `journal/modele-journal-ia.md` vers `journal/journal-ia-ETU<mon numero>.md`
- [ ] Verifier avec A les noms de methodes de `Saisons` dont j'ai besoin au niveau 2 :
  - [ ] `Saisons::prixNuit(int $prixBase, string $nuit): int`
  - [ ] `Saisons::detailNuits(int $prixBase, string $arrivee, string $depart): array` retourne la liste `[nuit, prix]` ; le sous-total est la somme des prix
  - [ ] `Saisons::contientHauteSaison(string $arrivee, string $depart): bool` (pour R9)

---

# R2 : Disponibilite (niveau 1)

## Detail

- [ ] Une **seule requete SQL** avec parametres lies, qui compte les lignes en conflit : reservations `CONFIRMEE` **et** fermetures
- [ ] Condition de chevauchement : `arrivee_A < depart_B ET depart_A > arrivee_B`
- [ ] Seules les reservations `CONFIRMEE` bloquent (une `ANNULEE` ne bloque pas)
- [ ] Les fermetures bloquent avec les memes bornes (`debut` inclus, `fin` exclu)
- [ ] Un depart le jour J et une arrivee le jour J ne se chevauchent pas : utiliser `<` et `>`, jamais `<=` ni `>=`
- [ ] Pas de boucle PHP sur toutes les reservations
- [ ] Prevoir un parametre pour **ignorer une reservation precise** (`id <> :ignorer`), utile pour modifier un sejour
- [ ] Le refus s'affiche en texte clair (ex. « Bungalow occupe sur ces dates »)
- [ ] Controle seulement si la demande est valide (apres R1, R3, R4 de A)

## Fonctions a faire

- [ ] `Disponibilite::compterConflits(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignorerId = null): int`
- [ ] `Disponibilite::estLibre(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignorerId = null): bool` (vrai si 0 conflit)

## A faire a la main avant de coder (avec A)

| Periode 1 | Periode 2 | Chevauchement ? |
|---|---|---|
| 10 -> 14 janvier | 14 -> 16 janvier | Non |
| 10 -> 14 janvier | 13 -> 15 janvier | Oui |
| 10 -> 20 janvier | 12 -> 13 janvier | Oui |
| 10 -> 12 janvier | 10 -> 12 janvier | Oui |

- [ ] Repondre a la **question 2** dans `NOTES.md` : pourquoi accepter une arrivee le jour d'un depart, exemple de la vie reelle

## Jeux d'essai

| Bungalow | Sejour | Resultat attendu |
|---|---|---|
| Ylang | 14 -> 16 janvier 2027 | Refus : occupe |
| Ylang | 13 -> 15 janvier 2027 | Refus : occupe |
| Ylang | 12 -> 16 janvier 2027 | Refus : occupe |
| Ylang | 16 -> 18 janvier 2027 | Accepte |
| Vanille | 2 -> 4 mars 2027 | Refus : occupe (fermeture) |
| Vanille | 27 fevrier -> 1er mars 2027 | Accepte |
| Vanille | 8 -> 10 mars 2027 | Accepte |

- [ ] Verifier aussi qu'une reservation `ANNULEE` ne bloque pas

## Fin du niveau 1

- [ ] Commit par tache, message court en francais
- [ ] Noter chaque commit dans mon journal (date, heure, niveau, tache, hash 7 caracteres, jeu d'essai)
- [ ] Relire le code de A et noter une remarque dans « Relectures croisees »
- [ ] `git tag niveau-1`, puis `git push --tags`

---

# Niveau 2 : classe `Devis` (R8 a R12, R9)

Travail de A en parallele : saisons, week-end, sejour minimal (R5 a R7).

## R8 : remise de longue duree

- [ ] 10 % a partir de **7 nuits**, 15 % a partir de **14 nuits**, sinon 0 %
- [ ] S'applique au sous-total (somme des prix des nuits)
- [ ] Pas de pourcentage ecrit en dur a plusieurs endroits (constantes)
- [ ] `Devis::pourcentageDuree(int $nbNuits): int` retourne 0, 10 ou 15
- [ ] Jeux d'essai : B (7 nuits, 133 200), F (14 nuits, 555 000)

## R9 : remise de fidelite

- [ ] 5 % pour au moins **2** sejours termines, 8 % a partir de **5**
- [ ] **Ne s'applique pas** si au moins une nuit du sejour est de haute saison (non applicable, different de non cumulable)
- [ ] Sejour termine = reservation `CONFIRMEE` dont le **depart est a la date du jour ou avant**
- [ ] Un sejour annule ou futur ne compte pas
- [ ] Le courriel identifie le client : ignorer majuscules et espaces autour (`LOWER(TRIM(email))`)
- [ ] Le comptage se fait en base, avec la date du jour en parametre
- [ ] Decider ou normaliser le courriel (insertion, comparaison, ou les deux) et le noter dans `NOTES.md`
- [ ] `Devis::compterSejoursTermines(PDO $db, string $email, string $jour): int`
- [ ] `Devis::pourcentageFidelite(int $sejoursTermines, bool $nuitHauteSaison): int` retourne 0, 5 ou 8
- [ ] Jeux d'essai :
  - [ ] C : `faly@exemple.mg`, 8 -> 15 fevrier 2027 : fidelite 8 % ecartee par la duree 10 %
  - [ ] D : `faly@exemple.mg`, 8 -> 13 fevrier 2027, 3 adultes + 1 enfant : fidelite 8 % (74 880)
  - [ ] D2 : `rakoto@exemple.mg`, 8 -> 13 fevrier 2027 : fidelite 5 % (46 800)
  - [ ] E : `faly@exemple.mg`, 13 -> 18 juillet 2027 : aucune remise (haute saison)
  - [ ] Un courriel saisi en `  FALY@Exemple.MG ` est reconnu
  - [ ] Niveau 3 : un sejour annule ou futur ne compte pas (recompter apres une annulation)

## R10 : non-cumul des remises

- [ ] On applique **une seule** remise : la plus forte
- [ ] En cas d'egalite de pourcentage, la remise de **longue duree** est retenue
- [ ] Remise en ariary = `sous_total x pourcentage / 100`, arrondie a l'entier le plus proche : `intdiv($sousTotal * $pct + 50, 100)`
- [ ] Le devis affiche le type de remise (duree ou fidelite) et son pourcentage
- [ ] `net = sous-total - remise`
- [ ] `Devis::choisirRemise(int $pctDuree, int $pctFidelite): array` retourne `['type' => ..., 'pourcentage' => ...]` (type « aucune » si les deux sont a 0)
- [ ] `Devis::montantRemise(int $sousTotal, int $pourcentage): int`
- [ ] Jeux d'essai : B, C, D, D2, E, F
- [ ] Repondre a la **question 3** dans `NOTES.md` : difference entre « non cumulable » (R10) et « non applicable » (R9)

## R11 : taxe de sejour

- [ ] 2 000 Ar par **adulte** et par nuit
- [ ] Comptee sur les **7 premieres nuits** seulement : `min($nbNuits, 7)`
- [ ] Les enfants sont exoneres
- [ ] Jamais remisee, payee **sur place** (hors acompte)
- [ ] `total = net + taxe`
- [ ] `Devis::taxe(int $adultes, int $nbNuits): int`
- [ ] Jeux d'essai : A (12 000), B (28 000), D (30 000), F (28 000), H (24 000)
- [ ] Repondre a la **question 4** dans `NOTES.md` : pourquoi 28 000 Ar pour 14 nuits

## R12 : acompte

- [ ] 30 % du **net** (apres remise, hors taxe)
- [ ] Arrondi au **millier d'ariary superieur** : `intdiv($net * 30 + 99999, 100000) * 1000`
- [ ] Sans depasser le net : `min($net, ...)`
- [ ] Si l'arrivee est dans **moins de 7 jours** (a la date du jour) : le **net entier** est exige
- [ ] Exactement 7 jours : 30 % (pas le net entier)
- [ ] `Devis::acompte(int $net, string $arrivee, string $jour): int` (utiliser `Dates::ecartJours($jour, $arrivee)`)
- [ ] Jeux d'essai :
  - [ ] A : net 612 000, acompte 184 000
  - [ ] B : net 1 198 800, acompte 360 000
  - [ ] D : net 861 120, acompte 259 000
  - [ ] D2 : net 889 200, acompte 267 000
  - [ ] E : net 1 350 000, acompte 405 000
  - [ ] F : net 3 145 000, acompte 944 000
  - [ ] G : date du jour 2027-02-26, arrivee 1er mars 2027, acompte = net entier 2 340 000
  - [ ] H : net 1 728 000, acompte 519 000
- [ ] Cas limites : net tres petit (acompte plafonne au net), arrivee a exactement 7 jours, arrivee a 6 jours

## Methode d'ensemble

- [ ] `Devis::calculer(PDO $db, array $demande, array $bungalow, string $jour): array` : nuits, prix des nuits, sous-total, remise duree, remise fidelite, la plus forte, net, taxe, total, acompte

## Integration (avec A)

- [ ] Brancher `Devis::calculer` dans `Sejour::evaluer`, apres les controles et le sejour minimal
- [ ] Afficher : nombre de nuits, sous-total, remise (type et %), net, taxe, total, acompte, detail nuit par nuit
- [ ] Passer le nombre de nuits et les pourcentages en **texte** (une valeur entiere s'affiche « X Ar » dans la vue)
- [ ] Passer `saisie` a `page()` pour que le bouton « Reserver » garde ses champs caches
- [ ] Relecture croisee du code de A, journal, `git tag niveau-2`, `git push --tags`

---

# Niveau 3 : reservation sure (R15) et `concurrence.php`

Travail de A en parallele : annulation (R13, R14).

## R15 : reservation sure

- [ ] Verification de disponibilite **et** insertion dans la **meme** transaction
- [ ] Transaction verrouillee des le debut : `$db->exec('BEGIN IMMEDIATE')` (pas `beginTransaction()`, qui fait un `BEGIN` simple)
- [ ] `COMMIT` en cas de succes, `ROLLBACK` dans **tous** les autres cas (refus, exception), avec `try/catch/finally`
- [ ] La route `POST /reserver` refait tous les controles et le calcul du devis avant d'enregistrer
- [ ] Insertion : bungalow, nom, courriel, dates, adultes, enfants, statut `CONFIRMEE`, **net**, **taxe**, **acompte dans `verse`**, `cree_le` = date du jour (parametre)
- [ ] Un numero de bungalow inexistant est refuse
- [ ] Message de confirmation ou d'erreur via `message` (`ok` ou `erreur`)
- [ ] Aucune methode appelee dans la transaction n'en ouvre une seconde
- [ ] `Reservation::enregistrer(PDO $db, array $demande, string $jour): array`
- [ ] Route `POST /reserver` courte, la logique reste dans `src/`

## Jeux d'essai

- [ ] Reserver deux fois de suite le meme sejour : le second est refuse (occupe)
- [ ] Annuler (avec A), puis recreer la **meme** reservation : acceptee
- [ ] Reservation Vanille du 10 au 15 aout 2027, client inconnu : net 1 458 000, taxe 20 000, acompte verse 438 000
- [ ] Verifier qu'aucune transaction ne reste ouverte apres un refus ou une exception

## `concurrence.php`

- [ ] Ouvrir **deux connexions** SQLite sur le meme fichier (copie de travail, pas la base de l'application)
- [ ] (a) **Sans verrou** : A verifie, B verifie, A insere, B insere, donc une double reservation passe
- [ ] (b) **Avec protection** : A fait `BEGIN IMMEDIATE`, B tente `BEGIN IMMEDIATE` et est bloque (« database is locked »), A fait `COMMIT`, B recommence et la disponibilite le refuse
- [ ] Regler un timeout court sur la connexion B (`PDO::ATTR_TIMEOUT` ou `PRAGMA busy_timeout`)
- [ ] Messages clairs pour chaque etape (« (a) double reservation obtenue », « (b) seconde demande refusee »)
- [ ] Repartir d'une base neuve a chaque execution
- [ ] Repondre a la **question 7** dans `NOTES.md` : sequence d'evenements qui produit une double reservation, puis role de `BEGIN IMMEDIATE`

## Fin du niveau 3

- [ ] Relecture croisee du code de A, journal, `git tag niveau-3`, `git push --tags`

---

# Bonus (facultatifs)

## Bonus A : prochaine arrivee libre

- [x] Pour un bungalow, un nombre de nuits et une date de debut, trouver la premiere arrivee avec ces nuits consecutives libres (ou « aucune » dans un horizon d'un an)
- [x] Reutiliser `Disponibilite::estLibre`, l'ajouter a la page (route `POST /prochaine-arrivee`, methode `Disponibilite::prochaineArriveeLibre`)

## Bonus B : declencheur

- [ ] Ecrire `bonus-declencheur.sql` : `TRIGGER` SQLite qui refuse l'insertion d'une reservation `CONFIRMEE` chevauchante, avec le message `CHEVAUCHEMENT`
- [ ] Le montrer avec deux `INSERT` directs
- [ ] Repondre a la **question bonus** : le declencheur rend-il `BEGIN IMMEDIATE` inutile ?

---

# Livraison (ma part)

- [ ] Reponses aux questions 2, 3, 4, 7 et bonus dans `NOTES.md`
- [ ] Ma part des **5 cas limites** (exigence, cas, decision, comment verifie), par exemple : arrivee a exactement 7 jours (R12), net tres petit (R12), courriel avec majuscules et espaces (R9), sejour annule non compte (R9), arrivee le jour d'un depart (R2)
- [ ] Mon **bogue le plus instructif** (5 lignes : symptome, cause, correction)
- [ ] Mon journal de bord : toutes les lignes avec hash, relectures croisees, etiquettes des 3 niveaux
- [ ] Mon journal IA : une ligne par echange important, bilan de 3 a 5 lignes, declaration cochee
- [ ] Captures d'ecran : un devis, une reservation
- [ ] Dernier `git push` et `git push --tags` **avant la cloture**
- [ ] Aucun mot de passe ni donnee personnelle reelle dans le depot

---

# Rythme de travail

1. Coder une tache (une regle ou un jeu d'essai)
2. Verifier avec le jeu d'essai du sujet
3. `git add`, puis `git commit -m "Ajout de la requete de disponibilite"`
4. `git log --oneline` : recopier les 7 premiers caracteres du hash
5. Noter la ligne dans le journal de bord
6. Si l'IA a aide : une ligne dans le journal IA
7. `git push` apres chaque commit (le journal part dans le commit suivant)