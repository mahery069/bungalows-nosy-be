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


## Bilan personnel (trois à cinq lignes)

1. R1 (dates) et R3 (capacite) ont ete codes a la main, sans IA.
2. R4 (duree max 30 nuits, au moins 1 adulte) et le squelette Sejour::evaluer ont ete faits avec l'aide de l'IA ; j'ai relu et compris le code, la route POST /devis a ete ecrite a la main.
3. Les tests en ligne de commande m'ont permis de verifier les cas du jeu d'essai sans ouvrir le navigateur.
4. Je sais expliquer sans aide : R1, R3 et R4 (dates strictes AAAA-MM-JJ, arrivee pas dans le passe, depart strictement apres ; adultes + enfants/2 ; 30 nuits max, au moins 1 adulte), ainsi que la chaine Sejour::evaluer et la route POST /devis.

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
