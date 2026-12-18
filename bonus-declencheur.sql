-- Bonus B : Déclencheur SQLite pour refuser les réservations CONFIRMEE chevauchantes
-- Ce trigger se déclenche AVANT l'insertion d'une réservation avec statut 'CONFIRMEE'
-- Il vérifie les chevauchements avec d'autres réservations CONFIRMEE et les fermetures
-- Si chevauchement détecté : annule l'insertion avec message 'CHEVAUCHEMENT'

-- Supprimer l'ancien trigger s'il existe
DROP TRIGGER IF EXISTS trg_reservation_chevauchement;

-- Trigger sur INSERT
CREATE TRIGGER trg_reservation_chevauchement
BEFORE INSERT ON reservation
FOR EACH ROW
WHEN NEW.statut = 'CONFIRMEE'
BEGIN
    -- Vérifier chevauchement avec autres réservations CONFIRMEE (même bungalow)
    SELECT CASE
        WHEN EXISTS (
            SELECT 1 FROM reservation r
            WHERE r.id_bungalow = NEW.id_bungalow
              AND r.statut = 'CONFIRMEE'
              AND r.arrivee < NEW.depart
              AND r.depart > NEW.arrivee
        ) THEN RAISE(ABORT, 'CHEVAUCHEMENT')
    END;

    -- Vérifier chevauchement avec fermetures (même bungalow)
    SELECT CASE
        WHEN EXISTS (
            SELECT 1 FROM fermeture f
            WHERE f.id_bungalow = NEW.id_bungalow
              AND f.debut < NEW.depart
              AND f.fin > NEW.arrivee
        ) THEN RAISE(ABORT, 'CHEVAUCHEMENT')
    END;
END;

-- Trigger sur UPDATE (si on change arrivee/depart/statut vers CONFIRMEE)
DROP TRIGGER IF EXISTS trg_reservation_chevauchement_update;

CREATE TRIGGER trg_reservation_chevauchement_update
BEFORE UPDATE OF arrivee, depart, statut, id_bungalow ON reservation
FOR EACH ROW
WHEN NEW.statut = 'CONFIRMEE'
BEGIN
    -- Vérifier chevauchement avec autres réservations CONFIRMEE (exclure soi-même)
    SELECT CASE
        WHEN EXISTS (
            SELECT 1 FROM reservation r
            WHERE r.id_bungalow = NEW.id_bungalow
              AND r.statut = 'CONFIRMEE'
              AND r.id != NEW.id
              AND r.arrivee < NEW.depart
              AND r.depart > NEW.arrivee
        ) THEN RAISE(ABORT, 'CHEVAUCHEMENT')
    END;

    -- Vérifier chevauchement avec fermetures
    SELECT CASE
        WHEN EXISTS (
            SELECT 1 FROM fermeture f
            WHERE f.id_bungalow = NEW.id_bungalow
              AND f.debut < NEW.depart
              AND f.fin > NEW.arrivee
        ) THEN RAISE(ABORT, 'CHEVAUCHEMENT')
    END;
END;

-- ============================================================
-- DÉMONSTRATION : deux INSERT directs
-- ============================================================

-- 1. Première réservation (doit passer)
INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
VALUES (1, 'Client Test 1', 'test1@exemple.com', '2027-06-10', '2027-06-15', 2, 0, 'CONFIRMEE', 500000, 20000, 150000, '2026-12-18');

-- 2. Deuxième réservation CHEVAUCHANTE (doit échouer avec 'CHEVAUCHEMENT')
INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
VALUES (1, 'Client Test 2', 'test2@exemple.com', '2027-06-12', '2027-06-17', 2, 0, 'CONFIRMEE', 500000, 20000, 150000, '2026-12-18');

-- 3. Troisième réservation NON chevauchante (doit passer)
INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
VALUES (1, 'Client Test 3', 'test3@exemple.com', '2027-06-20', '2027-06-25', 2, 0, 'CONFIRMEE', 500000, 20000, 150000, '2026-12-18');

-- ============================================================
-- QUESTION BONUS : Le déclencheur rend-il BEGIN IMMEDIATE inutile ?
-- ============================================================
/*
RÉPONSE : NON, le déclencheur NE rend PAS BEGIN IMMEDIATE inutile.

RAISONS :
1. Le trigger ne protège que les INSERT/UPDATE directs en SQL pur.
   L'application PHP utilise des transactions (BEGIN IMMEDIATE) pour :
   - Re-vérifier la disponibilité DANS la transaction (pattern check-then-insert)
   - Gérer l'atomicité de l'opération complète (réservation + éventuels effets de bord)
   - Protéger contre les accès concurrents au niveau application

2. BEGIN IMMEDIATE verrouille la base AU DÉBUT de la transaction (mode réservoir).
   Cela empêche d'autres connexions de modifier la base pendant la transaction.
   Le trigger ne fait que valider au moment de l'INSERT, mais ne verrouille pas avant.

3. Sans BEGIN IMMEDIATE (avec juste BEGIN) : race condition possible
   - Connexion A : BEGIN → vérifie dispo → libre
   - Connexion B : BEGIN → vérifie dispo → libre
   - Connexion A : INSERT → trigger passe → COMMIT
   - Connexion B : INSERT → trigger ÉCHOUE (car A a commit) → erreur SQLITE_CONSTRAINT
   → L'erreur est gérée, mais l'expérience utilisateur est dégradée (échec au commit)

4. Avec BEGIN IMMEDIATE :
   - Connexion A : BEGIN IMMEDIATE → verrouille la base
   - Connexion B : BEGIN IMMEDIATE → BLOQUE (busy_timeout) → attend A
   - Connexion A : vérifie → INSERT → COMMIT → libère verrou
   - Connexion B : obtient verrou → re-vérifie → voit occupation → refuse proprement
   → Meilleure UX, pas d'erreur SQLITE_CONSTRAINT inattendue

5. Le trigger est une SÉCURITÉ DE DERNIER RECOURS (defense in depth) :
   - Protège contre INSERT directs (admin, scripts, bugs code)
   - Ne remplace PAS la logique applicative de concurrence
   - BEGIN IMMEDIATE + re-vérif + trigger = protection complète

CONCLUSION : Les deux sont COMPLÉMENTAIRES, pas redondants.
*/