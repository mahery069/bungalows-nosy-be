<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Enchaine les controles d'une demande de sejour et prepare le resultat pour la vue. */
final class Sejour
{
    /**
     * Retourne ['erreurs' => [...], 'lignes' => [...], 'detail' => [...], 'reservable' => bool].
     * Niveau 1 : Validation (R1, R3, R4) puis Disponibilite (R2).
     * La disponibilite n'est controlee que si la demande est valide.
     */
    public static function evaluer(PDO $db, array $demande, string $jour): array
    {
        $stmt = $db->prepare('SELECT * FROM bungalow WHERE id = ?');
        $stmt->execute([$demande['id_bungalow']]);
        $bungalow = $stmt->fetch() ?: null;

        $erreurs = Validation::verifier($demande, $bungalow, $jour);

        if ($erreurs === [] && $bungalow !== null) {
            if (!Disponibilite::estLibre($db, (int) $bungalow['id'], $demande['arrivee'], $demande['depart'])) {
                $erreurs[] = 'Ce bungalow est occupe sur ces dates.';
            }
        }

        return [
            'erreurs' => $erreurs,
            'lignes' => [],
            'detail' => [],
            'reservable' => $erreurs === [],
        ];
    }
}
