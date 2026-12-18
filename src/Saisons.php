<?php
declare(strict_types=1);

namespace Bungalows;

use Bungalows\Dates;

/**
 * STUB TEMPORAIRE pour développer Devis en parallèle.
 * À remplacer par la vraie implémentation de Personne A (R5, R6, R7).
 */
final class Saisons
{
    /** Coefficient de saison : 100 (basse), 120 (moyenne), 150 (haute). */
    public static function coefficient(string $nuit): int
    {
        $m = (int) substr($nuit, 5, 2);
        $d = (int) substr($nuit, 8, 2);

        // Haute : 15 juil - 15 sept, 15 déc - 5 janv
        if (($m === 7 && $d >= 15) || ($m === 8) || ($m === 9 && $d <= 15)) return 150;
        if (($m === 12 && $d >= 15) || ($m === 1 && $d <= 5)) return 150;

        // Moyenne : 1 mai - 14 juil, 16 sept - 30 nov
        if (($m === 5) || ($m === 6) || ($m === 7 && $d <= 14)) return 120;
        if (($m === 9 && $d >= 16) || ($m === 10) || ($m === 11)) return 120;

        // Basse : reste
        return 100;
    }

    public static function estHaute(string $nuit): bool
    {
        return self::coefficient($nuit) === 150;
    }

    /** Prix d'une nuit : base * saison% * week-end% / 10000, arrondi. */
    public static function prixNuit(int $prixBase, string $nuit): int
    {
        $saison = self::coefficient($nuit);
        $weekend = self::estWeekend($nuit) ? 120 : 100;
        return intdiv($prixBase * $saison * $weekend + 5000, 10000);
    }

    /** Détail nuit par nuit : [ [nuit, prix], ... ] */
    public static function detailNuits(int $prixBase, string $arrivee, string $depart): array
    {
        $nuits = Dates::nuits($arrivee, $depart);
        $detail = [];
        foreach ($nuits as $n) {
            $detail[] = [$n, self::prixNuit($prixBase, $n)];
        }
        return $detail;
    }

    /** Vrai si au moins une nuit du séjour est en haute saison (pour R9). */
    public static function contientHauteSaison(string $arrivee, string $depart): bool
    {
        foreach (Dates::nuits($arrivee, $depart) as $n) {
            if (self::estHaute($n)) return true;
        }
        return false;
    }

    /** Séjour minimal : 5 si 24 déc - 1er janv, 3 si haute saison, sinon 1. */
    public static function sejourMinimal(string $arrivee, string $depart): int
    {
        foreach (Dates::nuits($arrivee, $depart) as $n) {
            $m = (int) substr($n, 5, 2);
            $d = (int) substr($n, 8, 2);
            // 24 déc - 1er janv inclus
            if (($m === 12 && $d >= 24) || ($m === 1 && $d <= 1)) return 5;
        }
        if (self::contientHauteSaison($arrivee, $depart)) return 3;
        return 1;
    }

    private static function estWeekend(string $nuit): bool
    {
        $dt = Dates::lire($nuit);
        return $dt !== null && in_array((int) $dt->format('N'), [5, 6], true); // ven=5, sam=6
    }
}