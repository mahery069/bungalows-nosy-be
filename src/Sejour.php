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
        if (!empty($erreurs)) {
            return ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false];
        }

        // 3. Disponibilité (R2)
        if (!Disponibilite::estLibre($db, $bungalow['id'], $demande['arrivee'], $demande['depart'])) {
            return ['erreurs' => ['Bungalow occupé sur ces dates'], 'lignes' => [], 'detail' => [], 'reservable' => false];
        }

        // 4. Séjour minimal (R7) - utilise Saisons::sejourMinimal
        $sejourMin = Saisons::sejourMinimal($demande['arrivee'], $demande['depart']);
        $nbNuits = count(Saisons::detailNuits($bungalow['prix_base'], $demande['arrivee'], $demande['depart']));
        if ($nbNuits < $sejourMin) {
            return ['erreurs' => ["Séjour minimal de $sejourMin nuit(s) requis"], 'lignes' => [], 'detail' => [], 'reservable' => false];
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