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

    // R9 : fidélité
    private const PCT_FID_5 = 5;
    private const PCT_FID_8 = 8;
    private const SEUIL_FID_5 = 2;
    private const SEUIL_FID_8 = 5;

    /** % remise durée : 0, 10 ou 15. */
    public static function pourcentageDuree(int $nbNuits): int
    {
        if ($nbNuits >= self::SEUIL_15) return self::PCT_15;
        if ($nbNuits >= self::SEUIL_10) return self::PCT_10;
        return 0;
    }

    /** Compte les séjours terminés (CONFIRMEE, depart <= jour). Email normalisé. */
    public static function compterSejoursTermines(PDO $db, string $email, string $jour): int
    {
        $emailNorm = strtolower(trim($email));
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM reservation
             WHERE LOWER(TRIM(email)) = :email
               AND statut = \'CONFIRMEE\'
               AND depart <= :jour'
        );
        $stmt->execute([':email' => $emailNorm, ':jour' => $jour]);
        return (int) $stmt->fetchColumn();
    }

    /** % fidélité : 0, 5 ou 8. Ne s'applique pas si nuit haute saison. */
    public static function pourcentageFidelite(int $sejoursTermines, bool $nuitHauteSaison): int
    {
        if ($nuitHauteSaison) return 0;
        if ($sejoursTermines >= self::SEUIL_FID_8) return self::PCT_FID_8;
        if ($sejoursTermines >= self::SEUIL_FID_5) return self::PCT_FID_5;
        return 0;
    }

    /** R10 : non-cumul. Choisit la remise la plus forte. Égalité -> durée. */
    public static function choisirRemise(int $pctDuree, int $pctFidelite): array
    {
        if ($pctDuree === 0 && $pctFidelite === 0) {
            return ['type' => 'aucune', 'pourcentage' => 0];
        }
        if ($pctDuree >= $pctFidelite) {
            return ['type' => 'duree', 'pourcentage' => $pctDuree];
        }
        return ['type' => 'fidelite', 'pourcentage' => $pctFidelite];
    }
}