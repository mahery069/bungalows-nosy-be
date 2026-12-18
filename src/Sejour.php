<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Bungalows\Validation;
use Bungalows\Disponibilite;
use Bungalows\Saisons;
use Bungalows\Devis;
use Bungalows\Dates;

/** Sejour : enchaine Validation, Disponibilite, sejour minimal, Devis. */
final class Sejour
{
    /**
     * Évalue une demande de séjour.
     *
     * @return array ['erreurs' => [], 'lignes' => [], 'detail' => [], 'reservable' => bool]
     */
    public static function evaluer(PDO $db, array $demande, string $jour): array
    {
        // 1. Récupérer le bungalow
        $stmt = $db->prepare('SELECT * FROM bungalow WHERE id = :id');
        $stmt->execute([':id' => $demande['id_bungalow']]);
        $bungalow = $stmt->fetch();

        // 2. Validation (R1, R3, R4)
        $erreurs = Validation::verifier($demande, $bungalow, $jour);

        // 3. Si valide, vérifier disponibilité (R2) et séjour minimal (R7)
        if (empty($erreurs) && $bungalow !== null) {
            // R7 : séjour minimal
            $minimum = Saisons::sejourMinimal($demande['arrivee'], $demande['depart']);
            $nuits = Dates::ecartJours($demande['arrivee'], $demande['depart']);
            if ($nuits < $minimum) {
                $erreurs[] = sprintf(
                    'Séjour trop court : %d nuit(s) minimum pour ces dates, %d demandée(s).',
                    $minimum,
                    $nuits
                );
            }

            // R2 : disponibilité
            if (!Disponibilite::estLibre($db, (int) $bungalow['id'], $demande['arrivee'], $demande['depart'])) {
                $erreurs[] = 'Ce bungalow est occupé sur ces dates.';
            }
        }

        // 4. S'il y a des erreurs, retourner sans devis
        if (!empty($erreurs)) {
            return [
                'erreurs' => $erreurs,
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ];
        }

        // 5. Devis (R8-R12)
        $devis = Devis::calculer($db, $demande, $bungalow, $jour);

        // Préparer lignes pour affichage (nbNuits et pourcentages en texte pour éviter formatage monétaire)
        $lignes = [
            ['Nombre de nuits', (string) $devis['nbNuits']],
            ['Sous-total', $devis['sousTotal']],
            ['Remise (' . $devis['remiseType'] . ' ' . (string) $devis['remisePourcentage'] . '%)', -$devis['remiseMontant']],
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