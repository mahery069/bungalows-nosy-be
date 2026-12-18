<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Bungalows\Sejour;
use Bungalows\Dates;

/** Reservation : enregistrement dans transaction BEGIN IMMEDIATE (R15). */
final class Reservation
{
    /**
     * Enregistre une réservation après vérifications complètes.
     *
     * @return array ['ok' => bool, 'message' => string, 'id' => int|null]
     */
    public static function enregistrer(PDO $db, array $demande, string $jour): array
    {
        // 1. Refaire toutes les vérifications via Sejour::evaluer
        $resultat = Sejour::evaluer($db, $demande, $jour);

        if (!empty($resultat['erreurs'])) {
            return [
                'ok' => false,
                'message' => implode(' ; ', $resultat['erreurs']),
                'id' => null,
            ];
        }

        $bungalow = $resultat['detail'] ? $demande : null; // on a déjà le bungalow dans Sejour
        // Récupérer le bungalow pour le prix de base
        $stmt = $db->prepare('SELECT * FROM bungalow WHERE id = :id');
        $stmt->execute([':id' => $demande['id_bungalow']]);
        $bungalow = $stmt->fetch();

        if (!$bungalow) {
            return ['ok' => false, 'message' => 'Bungalow inexistant', 'id' => null];
        }

        // 2. Transaction BEGIN IMMEDIATE
        try {
            $db->exec('BEGIN IMMEDIATE');

            // Re-vérifier disponibilité dans la transaction (avec ignorerId = null car nouvelle réservation)
            if (!\Bungalows\Disponibilite::estLibre($db, $bungalow['id'], $demande['arrivee'], $demande['depart'])) {
                $db->exec('ROLLBACK');
                return ['ok' => false, 'message' => 'Ce bungalow est occupé sur ces dates (concurrence).', 'id' => null];
            }

            // 3. Recalculer le devis pour avoir les montants finaux
            $devis = \Bungalows\Devis::calculer($db, $demande, $bungalow, $jour);

            // 4. Insertion
            $stmt = $db->prepare(
                'INSERT INTO reservation
                 (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
                 VALUES (:bid, :nom, :email, :arr, :dep, :ad, :enf, :stat, :net, :taxe, :verse, :jour)'
            );
            $stmt->execute([
                ':bid'   => $bungalow['id'],
                ':nom'   => $demande['nom_client'],
                ':email' => $demande['email'],
                ':arr'   => $demande['arrivee'],
                ':dep'   => $demande['depart'],
                ':ad'    => $demande['adultes'],
                ':enf'   => $demande['enfants'],
                ':stat'  => 'CONFIRMEE',
                ':net'   => $devis['net'],
                ':taxe'  => $devis['taxe'],
                ':verse' => $devis['acompte'],
                ':jour'  => $jour,
            ]);

            $id = (int) $db->lastInsertId();

            $db->exec('COMMIT');

            return [
                'ok' => true,
                'message' => "Réservation #$id confirmée. Acompte de " . number_format($devis['acompte'], 0, ',', ' ') . " Ar versé.",
                'id' => $id,
            ];
        } catch (\Throwable $e) {
            // ROLLBACK dans tous les cas d'erreur
            if ($db->inTransaction()) {
                $db->exec('ROLLBACK');
            }
            return [
                'ok' => false,
                'message' => 'Erreur lors de l\'enregistrement : ' . $e->getMessage(),
                'id' => null,
            ];
        }
    }
}