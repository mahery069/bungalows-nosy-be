<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Disponibilité : chevauchement avec réservations CONFIRMEE et fermetures (R2). */
final class Disponibilite
{
    /**
     * Compte les conflits pour un bungalow sur une période.
     *
     * @param PDO $db
     * @param int $idBungalow
     * @param string $arrivee  Format AAAA-MM-JJ (inclus)
     * @param string $depart   Format AAAA-MM-JJ (exclu)
     * @param int|null $ignorerId  ID de réservation à ignorer (modification)
     * @return int Nombre de conflits (0 = libre)
     */
    public static function compterConflits(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignorerId = null): int
    {
        $sql = <<<SQL
            SELECT COUNT(*) FROM (
                SELECT 1 FROM reservation
                WHERE id_bungalow = :bid
                  AND statut = 'CONFIRMEE'
                  AND arrivee < :depart
                  AND depart > :arrivee
                  AND (:ignorer IS NULL OR id <> :ignorer)
                UNION ALL
                SELECT 1 FROM fermeture
                WHERE id_bungalow = :bid
                  AND debut < :depart
                  AND fin > :arrivee
            )
        SQL;

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':bid' => $idBungalow,
            ':arrivee' => $arrivee,
            ':depart' => $depart,
            ':ignorer' => $ignorerId,
        ]);

        return (int) $stmt->fetchColumn();
    }

    /** Vrai si aucun conflit (zéro réservation CONFIRMEE ni fermeture chevauchante). */
    public static function estLibre(PDO $db, int $idBungalow, string $arrivee, string $depart, ?int $ignorerId = null): bool
    {
        return self::compterConflits($db, $idBungalow, $arrivee, $depart, $ignorerId) === 0;
    }
}