<?php
declare(strict_types=1);

namespace Bungalows;

use Bungalows\Dates;
use PDO;

/**
 * STUB TEMPORAIRE pour Validation (R1, R3, R4) - responsabilité Personne A.
 * À remplacer par la vraie implémentation de A.
 */
final class Validation
{
    /** Retourne liste des textes de refus. */
    public static function verifier(array $demande, ?array $bungalow, string $jour): array
    {
        $erreurs = [];

        $arrivee = $demande['arrivee'] ?? '';
        $depart = $demande['depart'] ?? '';
        $adultes = (int) ($demande['adultes'] ?? 0);
        $enfants = (int) ($demande['enfants'] ?? 0);

        // R1: dates valides
        $dtArrivee = Dates::lire($arrivee);
        $dtDepart = Dates::lire($depart);
        $dtJour = Dates::lire($jour);

        if ($dtArrivee === null || $dtDepart === null) {
            return ['Date invalide'];
        }

        if ($dtArrivee < $dtJour) {
            return ['Arrivée dans le passé'];
        }

        if ($dtDepart <= $dtArrivee) {
            return ['Départ doit être après arrivée'];
        }

        // R4: durée max 30 nuits, au moins 1 adulte
        $nbNuits = count(Dates::nuits($arrivee, $depart));
        if ($nbNuits > 30) {
            $erreurs[] = 'Séjour trop long (max 30 nuits)';
        }
        if ($adultes < 1) {
            $erreurs[] = 'Au moins un adulte requis';
        }

        // R3: capacité
        if ($bungalow !== null) {
            $capacite = $bungalow['capacite'];
            $occupants = $adultes + (int) (($enfants + 1) / 2); // ceil(enfants/2)
            if ($occupants > $capacite) {
                $erreurs[] = "Capacité dépassée ($occupants > $capacite)";
            }
        } else {
            $erreurs[] = 'Bungalow inexistant';
        }

        return $erreurs;
    }
}