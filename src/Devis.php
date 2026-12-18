<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Bungalows\Saisons;
use Bungalows\Dates;

/** Devis : sous-total, remises, non-cumul, net, taxe, acompte (R8 à R12, R9). */
final class Devis
{
    // Constantes pour éviter les valeurs en dur
    private const SEUIL_10 = 7;
    private const SEUIL_15 = 14;
    private const PCT_10 = 10;
    private const PCT_15 = 15;

    /** % remise durée : 0, 10 ou 15. */
    public static function pourcentageDuree(int $nbNuits): int
    {
        if ($nbNuits >= self::SEUIL_15) return self::PCT_15;
        if ($nbNuits >= self::SEUIL_10) return self::PCT_10;
        return 0;
    }
}