<?php
declare(strict_types=1);

namespace Bungalows;

/** Penalite d'annulation (R13). Montants en ariary, entiers. */
final class Annulation
{
    // Seuils en jours avant l'arrivee
    public const SEUIL_GRATUIT = 14;   // 14 jours ou plus : 0 %
    public const SEUIL_30 = 7;         // 7 a 13 jours : 30 %
    public const SEUIL_70 = 2;         // 2 a 6 jours : 70 %, sinon 100 %

    /** Pourcentage de penalite selon le nombre de jours avant arrive*/
    public static function pourcentage(int $joursAvant): int
    {
        if ($joursAvant >= self::SEUIL_GRATUIT) {
            return 0;
        }
        if ($joursAvant >= self::SEUIL_30) {
            return 30;
        }
        if ($joursAvant >= self::SEUIL_70) {
            return 70;
        }
        return 100;
    }

    /** Penalite en ariary : pourcentage du net, arrondi a l'entier le plus proche (0,5 vers le haut). */
    public static function montantPenalite(int $net, int $pourcentage): int
    {
        return intdiv($net * $pourcentage + 50, 100);
    }

   
    public static function calculer(int $net, int $verse, string $arrivee, string $dateAnnulation): array
    {
        $jours = Dates::ecartJours($dateAnnulation, $arrivee);
        $pourcentage = self::pourcentage($jours);
        $penalite = self::montantPenalite($net, $pourcentage);

        return [
            'jours' => $jours,
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'reste_du' => max(0, $penalite - $verse),
        ];
    }
}