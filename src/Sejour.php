<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Bungalows\Validation;
use Bungalows\Disponibilite;
use Bungalows\Saisons;
use Bungalows\Devis;

/** Sejour : enchaine Validation, Disponibilite, sejour minimal, Devis. */
final class Sejour
{
  
    public static function evaluer(PDO $db, array $demande, string $jour): array
    {
        // 1. Récupérer le bungalow
        $stmt = $db->prepare('SELECT * FROM bungalow WHERE id = :id');
        $stmt->execute([':id' => $demande['id_bungalow']]);
        $bungalow = $stmt->fetch();

        // 2. Validation (R1, R3, R4)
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

        // 5. Devis (R8-R12)
        $devis = Devis::calculer($db, $demande, $bungalow, $jour);

        // Préparer lignes pour affichage
        $lignes = [
            ['Nombre de nuits', $devis['nbNuits']],
            ['Sous-total', $devis['sousTotal']],
            ['Remise (' . $devis['remiseType'] . ' ' . $devis['remisePourcentage'] . '%)', -$devis['remiseMontant']],
            ['Net', $devis['net']],
            ['Taxe de séjour', $devis['taxe']],
            ['Total', $devis['total']],
            ['Acompte à verser', $devis['acompte']],
        ];

        return [
            'erreurs' => [],
            'lignes' => $lignes,
            'detail' => $devis['detail'],
            'reservable' => true,
        ];
    }
}