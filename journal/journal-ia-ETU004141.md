# Journal d'usage de l'IA individuel

**Nom et prénom :** TOLOTRY Ny Avo Sedra Niaina
**Numéro étudiant :** ET004141
**Binôme avec :** RAKOTONIAINA Harison Mahery (ETU004546)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 12h58 | Devin (SWE-2 Flash) | Aide pour ecrire le controle R4 : 30 nuits au plus et au moins un adulte | Modifiee | Messages de refus reformules en francais, insertion dans Validation.php | 30 nuits acceptees, 31 refusees, 0 adulte refuse, refus cumules | - |
| 2| 12h59 | Devin (SWE-2 Flash) | Tester les cas R1, R3 et R4 du jeu d'essai niveau 1 | Gardee | - | 11 cas verifies en ligne de commande, tous conformes | - |
| 3 | 13h15 | Devin (SWE-2 Flash) | Generer le squelette de Sejour::evaluer (Validation puis Disponibilite) | Modifiee | Code relu et compris avant validation ; la route POST /devis a ete ecrite a la main | 6 cas du niveau 1 via curl : capacite, occupe, fermeture | `6d0d87a` `d727e8e` |
| 4 | 13h40 | Claude | Aide pour ecrire prixNuit et detailNuits (R6) : prix d'une nuit, week-end +20 %, arrondi entier | Modifiee | Formules relues et testees sur les exemples du sujet | 3 prix unitaires + 5 sous-totaux (A, B, E, F, H) tous exacts | `59c647f` `833918f` |
| 5 | 13h58 | Claude | Aide pour ecrire estPeriodeNoel, contientHauteSaison et sejourMinimal (R7) | Modifiee | Logique relue et testee sur les cas limites | 5 cas du sujet conformes (Noel = 5, haute = 3, basse = 1) | `402ad37` `a4ef942` `b0b3f2b` |
| 6 | 14h20 | Devin (SWE-2 Flash) | Tester l'integration du sejour minimal dans Sejour::evaluer | Gardee | - | 4 cas via curl : 2 refus « sejour trop court », 2 acceptes | `ebe2ba8` |
| 7 | 15h08 | Claude | Exemple similaire pour une penalite d'annulation a paliers en jours | Modifiee | Exemple adapte a mon cas : j'ai code Annulation::pourcentage et calculer moi-meme | 3 cas du sujet (Rakoto) exacts : 0 %, 30 %, 70 % | `b929f99` `c1e355b` |
| 8 | 15h40 | Devin (SWE-2 Flash) | Correction du calcul R14 : j'avais code les seuils doubles a la main mais j'etais bloque | Modifiee | Seuils 28/14/4 en haute saison via Saisons::estHaute(nuit d'arrivee) ; annuler() (annulation logique + 3 refus) ajoute dans la meme aide | 4 cas haute saison (Vanille aout) + 3 regression Rakoto : tous exacts ; 3 refus verifies | `e43b1d8` |
| 9 | 15h47 | Devin (SWE-2 Flash) | Aide pour la route POST /annuler/@id | Modifiee | Route courte relue : lit la date du jour, appelle Annulation::annuler, affiche message ok/erreur | curl : annulation #5 acceptee, #3 refusee (deja annulee) | `56da1e5` |
| 10 | 16h10 | Devin (SWE-2 Flash) | Aide pour le declencheur SQL du bonus : j'avais une petite erreur de logique dans la condition de chevauchement | Modifiee | Condition WHEN corrigee (statut CONFIRMEE + chevauchement strict) ; NOTES.md rempli a la main sans IA | 2 INSERT directs verifies : CHEVAUCHEMENT refuse, sans chevauchement passe | `5f1e45c` |



## Bilan personnel (trois à cinq lignes)

1. R1 (dates) et R3 (capacite) ont ete codes a la main, sans IA.
2. R4 (duree max 30 nuits, au moins 1 adulte) et le squelette Sejour::evaluer ont ete faits avec l'aide de l'IA ; R6 et R7 ont ete aides par Claude ; pour R13 j'ai seulement demande un exemple similaire a Claude puis j'ai code moi-meme ; pour R14 j'ai code a la main, je suis bloque, puis l'IA a corrige. La route POST /devis a ete ecrite a la main.
3. Les tests en ligne de commande m'ont permis de verifier les cas du jeu d'essai sans ouvrir le navigateur.
4. Je sais expliquer sans aide : R1, R3, R4, R6, R7 et le calcul R13 (dates strictes AAAA-MM-JJ ; adultes + enfants/2 ; 30 nuits max ; prix d'une nuit avec saison et week-end ; sejour minimal ; paliers de penalite d'annulation).

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
