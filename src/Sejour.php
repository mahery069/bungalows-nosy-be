<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Enchaine les controles d'une demande de sejour et prepare le resultat pour la vue. */
final class Sejour
{
  
    public static function evaluer(PDO $db, array $demande, string $jour): array
    {
        $stmt = $db->prepare('SELECT * FROM bungalow WHERE id = ?');
        $stmt->execute([$demande['id_bungalow']]);
        $bungalow = $stmt->fetch() ?: null;

        $erreurs = Validation::verifier($demande, $bungalow, $jour);
        $valide = $erreurs === [];

        if ($valide && $bungalow !== null) {
            // R7 : sejour minimal
            $minimum = Saisons::sejourMinimal($demande['arrivee'], $demande['depart']);
            $nuits = Dates::ecartJours($demande['arrivee'], $demande['depart']);
            if ($nuits < $minimum) {
                $erreurs[] = sprintf(
                    'Sejour trop court : %d nuit(s) minimum pour ces dates, %d demandee(s).',
                    $minimum,
                    $nuits
                );
            }

            // R2 : disponibilite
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